@extends('layouts.app')

@section('title', 'ICT Field Cepu')

@section('content')
<style>
@keyframes gradientMove {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}
.animated-bg-gradient {
  background: linear-gradient(120deg, #fff9, #dbeafecc 50%, #fecaca99 100%);
  background-size: 200% 200%;
  animation: gradientMove 10s ease-in-out infinite;
}
/* Mirror the camera feed and overlay on the register page */
#face-live-wrap video,
#face-live-wrap canvas {
  transform: scaleX(-1) !important;
  object-fit: contain !important;
}
/* Fix canvas positioning */
#face-canvas {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
}
/* Responsive video container */
#face-live-wrap {
  position: relative;
  width: 100%;
  min-height: 300px;
  background: #000;
}
#face-video {
  width: 100%;
  height: 100%;
  display: block;
}
</style>

<div class="min-h-screen flex items-start justify-center pt-16 md:pt-20 pb-12 relative overflow-hidden" style="background: url('/image_1.jpg') center center / cover no-repeat;">
  <div class="absolute inset-0" style="backdrop-filter: blur(0.1px);"></div>
  <div class="absolute inset-0 animated-bg-gradient"></div>

  <div class="w-full max-w-xl relative z-10 mt-6 md:mt-10 mb-10 animate__animated animate__fadeIn flex flex-col">
    <div class="bg-white border-2 border-blue-200 rounded-2xl shadow-2xl px-6 sm:px-10 md:px-16 py-8 md:py-12">
      <div class="flex flex-col items-center mb-8">
        <img src="{{ asset('image/pep-x-nobg.png') }}" alt="Pertamina" class="h-12 mb-4">
        <h2 class="text-2xl font-extrabold text-blue-700 mb-2 animate__animated animate__fadeIn">
          ICT Field Cepu
        </h2>
      </div>

{{-- errors --}}
      @if ($errors->any())
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg animate__animated animate__shakeX">
          <p class="font-semibold mb-2">Please fix the following issues:</p>
          <ul class="list-disc list-inside">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      {{-- register form --}}
      <form method="POST" action="{{ route('register') }}" class="space-y-8" id="register-form">
        @csrf

        <div>
          <input type="hidden" name="face_embedding" id="face_embedding" />
        </div>

        <div>
          <label class="block text-blue-700 font-bold mb-2 uppercase tracking-wide">Full Name</label>
          <input type="text" name="name" value="{{ old('name') }}" class="w-full px-5 py-3 border-2 border-blue-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-blue-400 transition duration-200 font-semibold text-lg shadow-sm" placeholder="Enter your full name" required>
        </div>

        <div>
          <label class="block text-blue-700 font-bold mb-2 uppercase tracking-wide">Email</label>
          <input type="email" name="email" value="{{ old('email') }}" class="w-full px-5 py-3 border-2 border-blue-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-blue-400 transition duration-200 font-semibold text-lg shadow-sm" placeholder="example@email.com" required>
        </div>

        <div>
          <label class="block text-blue-700 font-bold mb-2 uppercase tracking-wide">Password</label>
          <input type="password" name="password" class="w-full px-5 py-3 border-2 border-blue-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-blue-400 transition duration-200 font-semibold text-lg shadow-sm" placeholder="Minimum 6 characters" required>
        </div>

        <div>
          <label class="block text-blue-700 font-bold mb-2 uppercase tracking-wide">Confirm Password</label>
          <input type="password" name="password_confirmation" class="w-full px-5 py-3 border-2 border-blue-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-blue-400 transition duration-200 font-semibold text-lg shadow-sm" placeholder="Repeat your password" required>
        </div>

        <!-- Role removed: backend defaults to user -->

        {{-- Face registration block --}}
        <div class="mt-8">
          <label class="block text-blue-700 font-bold mb-2 uppercase tracking-wide">
            Face Registration
          </label>

          <div class="grid grid-cols-1 gap-4">
            {{-- Live camera --}}
            <div id="face-live-wrap" class="relative rounded-xl overflow-hidden border-2 border-blue-200">
              <video id="face-video" autoplay muted playsinline class="w-full bg-black"></video>
              <canvas id="face-canvas" class="absolute inset-0"></canvas>
            </div>

            {{-- Preview capture (initially hidden) --}}
            <div id="face-preview-wrap" class="hidden">
              <p class="text-sm text-gray-600 mb-2">Preview of the captured face:</p>
              <img id="face-preview" alt="Captured face preview"
                   class="w-full max-h-96 object-contain rounded-xl border-2 border-blue-200 bg-black/5" />
            </div>

            {{-- Controls --}}
            <div class="grid grid-cols-2 gap-4">
              <button type="button" id="btn-start-camera"
                class="w-full px-4 py-3 rounded-lg bg-blue-600 text-white font-semibold hover:bg-blue-700 transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                Start Camera
              </button>
              <button type="button" id="btn-reset"
                class="w-full px-4 py-3 rounded-lg bg-gray-200 font-semibold hover:bg-gray-300 transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                disabled>
                Reset
              </button>
            </div>

            <p id="face-status" class="text-sm text-gray-600">
              Camera is off. Click "Start Camera", center your face, and ensure good lighting.
            </p>
          </div>

          {{-- Hidden fields: landmarks & snapshot (base64) --}}
          <input type="hidden" name="face_descriptor" id="face_descriptor" />
          <input type="hidden" name="face_snapshot" id="face_snapshot" />
        </div>
        {{-- End face registration block --}}

        <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white py-4 rounded-xl hover:from-blue-700 hover:to-blue-800 transition duration-200 font-bold text-lg shadow-lg transform hover:scale-105 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none">
          <span id="submit-text">Register Now</span>
          <span id="submit-loading" class="hidden flex items-center gap-2">
            <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            Registering...
          </span>
        </button>
      </form>

      <div class="mt-8 text-center text-gray-600">
        <span>Already have an account?</span>
        <a href="{{ route('login') }}" class="text-blue-700 font-bold hover:underline ml-1 animate__animated animate__pulse animate__infinite">Sign in here</a>
      </div>
    </div>
  </div>
</div>

{{-- Face registration script (MediaPipe, main controller) --}}
{{-- Penting: gunakan type="module" karena file JS melakukan import ESM --}}
<script type="module" src="{{ asset('js/face_register.js') }}"></script>
<!-- ONNX Runtime Web (global `ort`) -->
<script src="https://cdn.jsdelivr.net/npm/onnxruntime-web/dist/ort.min.js"></script>

{{-- Form submission handling --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('register-form');
  const submitBtn = form.querySelector('button[type="submit"]');
  const submitText = document.getElementById('submit-text');
  const submitLoading = document.getElementById('submit-loading');

  if (form && submitBtn) {
    form.addEventListener('submit', function() {
      submitBtn.disabled = true;
      if (submitText) submitText.classList.add('hidden');
      if (submitLoading) submitLoading.classList.remove('hidden');
    });
  }
});
</script>
@endsection
