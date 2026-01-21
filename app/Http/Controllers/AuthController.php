<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Photo;
use App\Models\User;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            // role input removed from UI; backend will default to 'user'
            'password' => 'required|string|min:6',
            // Face registration payload from front-end (face_register.js or ONNX embedder)
            // Accept either descriptor (landmarks) or embedding (vector) but require one of them
            'face_descriptor' => 'nullable|string|required_without:face_embedding',
            'face_embedding' => 'nullable|string|required_without:face_descriptor',
            'face_snapshot' => 'required|string',
        ]);

        return DB::transaction(function () use ($validated) {
            // 1) Create user
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                // Default every public registration to user role
                'role' => User::ROLE_USER,
                'is_active' => false,
            ]);

            // 2) Decode snapshot (data URL) and store file under public disk
            $dataUrl = $validated['face_snapshot'];
            [$binary, $extension] = $this->decodeDataUrl($dataUrl);

            $filename = 'face_' . $user->id . '_' . now()->format('Ymd_His') . '.' . $extension;
            // Dedicated folder for user face registrations
            $relativePath = 'faces/registrations/' . $user->id . '/' . $filename; // stored on "public" disk
            Storage::disk('public')->put($relativePath, $binary);

            // 3) Persist Photo row with embedding JSON
            // Prefer embedding (from ONNX model ghostfacenet.onnx loaded client-side); fallback to descriptor
            $embeddingJson = $validated['face_embedding'] ?? $validated['face_descriptor'] ?? null;
            // ensure valid JSON
            $decoded = $embeddingJson !== null ? json_decode($embeddingJson, true) : null;
            if ($decoded === null) {
                // Clean up stored file if JSON invalid
                Storage::disk('public')->delete($relativePath);
                abort(422, 'Embedding/descriptor payload is invalid.');
            }

            Photo::create([
                'user_id' => $user->id,
                'filename' => $filename,
                'path' => $relativePath,
                'embedding' => json_encode($decoded),
                'description' => 'Face register at ' . now()->toDateTimeString(),
            ]);

            // 4) Optionally set user's foto to the stored snapshot path
            $user->foto = $relativePath;
            $user->save();

            return redirect()->route('login')->with('success', 'Registration successful, please log in!');
        });
    }

    // mapRole no longer used for public registration; retained for backward compatibility if needed

    /**
     * Decode a data URL like "data:image/jpeg;base64,..." into binary and extension
     * @return array{0:string,1:string}
     */
    private function decodeDataUrl(string $dataUrl): array
    {
        if (!str_starts_with($dataUrl, 'data:')) {
            abort(422, 'The face_snapshot format is invalid.');
        }
        [$meta, $data] = explode(',', $dataUrl, 2);
        // e.g. data:image/png;base64
        $extension = 'jpg';
        if (preg_match('#^data:image/(\w+);base64$#', $meta, $m)) {
            $ext = strtolower($m[1]);
            $extension = in_array($ext, ['jpeg','jpg','png','webp']) ? ($ext === 'jpeg' ? 'jpg' : $ext) : 'jpg';
        }
        $binary = base64_decode($data);
        if ($binary === false) {
            abort(422, 'Failed to decode face_snapshot.');
        }
        return [$binary, $extension];
    }



    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'Email not found']);
        }

        if (!Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => 'Incorrect password']);
        }

        if (! $user->is_active) {
            return back()->withErrors(['email' => 'Account is inactive, please contact the admin.']);
        }

        Auth::login($user);

        $role = Str::lower($user->role);

        if ($role === User::ROLE_ADMIN) {
            return redirect()->route('koor.progress');
        }

        if ($role === User::ROLE_HELPDESK) {
            return redirect()->route('koor.progress');
        }

        if ($role === User::ROLE_USER) {
            return redirect()->route('ict.dashboard');
        }

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'password_confirmation' => ['nullable', 'string', 'min:6'],
            'current_password' => ['nullable', 'string'],
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($request->filled('password')) {
            $isAdmin = Str::lower($user->role) === User::ROLE_ADMIN;

            if (! $isAdmin) {
                if (! $request->filled('current_password') || ! Hash::check($request->input('current_password'), $user->password)) {
                    return back()
                        ->withErrors(['current_password' => 'Current password is incorrect.'])
                        ->withInput($request->except(['password', 'password_confirmation', 'current_password']));
                }
            }

            $user->password = Hash::make($request->password);
        }

        if ($request->hasFile('foto')) {
            $foto = $request->file('foto');
            $path = $foto->store('foto', 'public');
            $user->foto = $path;
        }

        $user->save();

        return back()->with('success', 'Profile updated successfully!');
    }

    public function showProfile()
    {
        $user = auth()->user();
        return view('profile.profile', compact('user'));
    }

    public function editProfile()
    {
        $user = auth()->user();

        $currentUrl = url()->current();
        $previousUrl = url()->previous();
        $profileUpdateUrl = route('profile.update');

        if ($previousUrl
            && $previousUrl !== $currentUrl
            && $previousUrl !== $profileUpdateUrl) {
            session(['profile.previous_url' => $previousUrl]);
        }

        $returnUrl = session('profile.previous_url', route('profile.show'));

        return view('profile.profile_edit', [
            'user' => $user,
            'returnUrl' => $returnUrl,
        ]);
    }

    public function deleteProfilePhoto(Request $request)
    {
        $user = auth()->user();
        if ($user && $user->foto) {
            try {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->foto);
            } catch (\Throwable $e) {
                // ignore storage errors; proceed to nullify
            }
            $user->foto = null;
            $user->save();
        }
        return back()->with('success', 'Profile photo deleted successfully.');
    }
}
