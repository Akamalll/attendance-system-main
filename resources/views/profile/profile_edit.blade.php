@extends('layouts.dashboard')

@section('title', 'Edit Profile')

@section('content')
<section class="mx-auto max-w-3xl">
  @php
    $returnUrl = $returnUrl ?? session('profile.previous_url', route('profile.show'));
  @endphp
  <div class="mx-auto w-full rounded-2xl bg-white/90 p-6 shadow-xl ring-1 ring-black/5 backdrop-blur animate__animated animate__fadeIn">
    @if (session('success'))
      <div id="profileSuccessModal" class="fixed inset-0 z-[9999] hidden flex items-center justify-center" style="display:none;">
        <div class="absolute inset-0" data-modal-dismiss></div>
        <div
          id="profileSuccessDialog"
          role="dialog"
          aria-modal="true"
          aria-labelledby="profileSuccessTitle"
          aria-describedby="profileSuccessMessage"
          tabindex="-1"
          class="relative w-full max-w-md transform rounded-2xl bg-white p-6 shadow-2xl transition-all duration-200 ease-out opacity-0 scale-95 focus:outline-none"
        >
          <button type="button" id="closeSuccessModal" data-modal-dismiss class="absolute right-4 top-4 text-slate-400 transition hover:text-slate-600" aria-label="Close notification">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <path d="M6 6l12 12M6 18L18 6" />
            </svg>
          </button>
          <div class="flex flex-col items-center text-center">
            <span class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-full bg-green-100 text-green-600">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 6L9 17l-5-5" />
              </svg>
            </span>
            <h2 id="profileSuccessTitle" class="text-lg font-semibold text-slate-900">Saved Successfully</h2>
            <p id="profileSuccessMessage" class="mt-2 text-sm text-slate-500">{{ session('success') }}</p>
            <button type="button" id="ackSuccessModal" data-modal-dismiss data-modal-redirect="{{ $returnUrl }}" class="mt-5 inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-blue-700">
              Got it
            </button>
          </div>
        </div>
      </div>
    @endif
    @php
      $isAdmin = strtolower($user->role) === \App\Models\User::ROLE_ADMIN;
    @endphp
    <header class="mb-6 flex items-center gap-4">
      <span class="grid h-14 w-14 place-items-center rounded-full bg-blue-50 text-blue-600 ring-1 ring-blue-100">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-8 0v2"/><circle cx="12" cy="11" r="4"/></svg>
      </span>
      <div>
        <h1 class="text-xl font-bold text-slate-800">Edit Profile</h1>
        <p class="text-sm text-slate-500">Update your account information</p>
      </div>
    </header>

    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
      @csrf
      @method('PUT')

      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-1">
          <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Name</label>
          <input id="name" type="text" class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-200 @error('name') border-red-300 focus:ring-red-200 @enderror" name="name" value="{{ old('name', $user->name) }}" required autofocus>
          @error('name')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
          @enderror
        </div>

        <div class="sm:col-span-1">
          <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
          <input id="email" type="email" class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-200 @error('email') border-red-300 focus:ring-red-200 @enderror" name="email" value="{{ old('email', $user->email) }}" required>
          @error('email')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
          @enderror
        </div>

        <div class="sm:col-span-1">
          <label class="mb-2 block text-sm font-semibold text-slate-700">Role</label>
          <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ \App\Models\User::displayRole($user->role) }}</div>
        </div>

        <div class="sm:col-span-1">
          <label class="mb-2 block text-sm font-semibold text-slate-700">Joined</label>
          <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ $user->created_at->format('d M Y') }}</div>
        </div>
      </div>

      <div class="border-t border-slate-200 pt-5">
        <h2 class="text-lg font-semibold text-slate-800">Change Password</h2>

        <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
          @unless($isAdmin)
          <div class="sm:col-span-2">
            <label for="current_password" class="mb-2 block text-sm font-semibold text-slate-700">Current Password</label>
            <input id="current_password" type="password" name="current_password" autocomplete="current-password" class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-200 @error('current_password') border-red-300 focus:ring-red-200 @enderror">
            @error('current_password')
              <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
          </div>
          @endunless

          <div class="sm:col-span-1">
            <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">New Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-200 @error('password') border-red-300 focus:ring-red-200 @enderror">
            @error('password')
              <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
          </div>

          <div class="sm:col-span-1">
            <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Confirm Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-200 @error('password_confirmation') border-red-300 focus:ring-red-200 @enderror">
            @error('password_confirmation')
              <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
          </div>
        </div>
      </div>

      <div class="pt-2 flex items-center gap-3">
        <a href="{{ $returnUrl }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-200">
          Back
        </a>
        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg transition hover:bg-blue-700 hover:shadow-xl">
          Save Changes
        </button>
      </div>
    </form>
  </div>
</section>
@endsection

@push('scripts')
@if (session('success'))
<script>
  (function () {
    const defaultModalId = 'profileSuccessModal';

    function resolveElement(target) {
      if (!target) return null;
      return typeof target === 'string' ? document.getElementById(target) : target;
    }

    function getFocusableElements(container) {
      if (!container) return [];
      const selectors = [
        'a[href]',
        'button:not([disabled])',
        'textarea:not([disabled])',
        'input:not([disabled])',
        'select:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
      ];
      return Array.from(container.querySelectorAll(selectors.join(',')))
        .filter((element) => !element.hasAttribute('hidden') && element.offsetParent !== null);
    }

    const state = {
      previousActiveElement: null,
      keydownHandler: null,
      clickHandler: null,
    };

    function disableScroll() {
      document.documentElement.classList.add('overflow-hidden');
      document.body.classList.add('overflow-hidden');
    }

    function enableScroll() {
      document.documentElement.classList.remove('overflow-hidden');
      document.body.classList.remove('overflow-hidden');
    }

    function handleFocusTrap(event, dialog) {
      if (event.key !== 'Tab') {
        return;
      }

      const focusable = getFocusableElements(dialog);
      if (focusable.length === 0) {
        event.preventDefault();
        dialog.focus();
        return;
      }

      const first = focusable[0];
      const last = focusable[focusable.length - 1];

      if (event.shiftKey) {
        if (document.activeElement === first || document.activeElement === dialog) {
          event.preventDefault();
          last.focus();
        }
      } else {
        if (document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    }

    window.openEditProfileModal = function openEditProfileModal(modalTarget = defaultModalId) {
      const modal = resolveElement(modalTarget);
      if (!modal) return;

      const dialog = modal.querySelector('[role="dialog"]');
      if (!dialog) return;

      state.previousActiveElement = document.activeElement;

      disableScroll();

      modal.style.display = 'flex';
      modal.classList.remove('hidden');

      requestAnimationFrame(() => {
        dialog.classList.remove('opacity-0', 'scale-95');
        dialog.classList.add('opacity-100', 'scale-100');
      });

      state.keydownHandler = (event) => {
        if (event.key === 'Escape') {
          const redirectUrl = dismissTrigger.getAttribute('data-modal-redirect') || dismissTrigger.dataset.modalRedirect || null;
          closeEditProfileModal(modal, redirectUrl);
          return;
        }
        handleFocusTrap(event, dialog);
      };

        state.clickHandler = (event) => {
          const dismissTrigger = event.target.closest('[data-modal-dismiss]');
          if (dismissTrigger) {
            const redirectUrl = dismissTrigger.getAttribute('data-modal-redirect') || dismissTrigger.dataset.modalRedirect || null;
            closeEditProfileModal(modal, redirectUrl);
          }
        };

      document.addEventListener('keydown', state.keydownHandler);
      modal.addEventListener('click', state.clickHandler);
    };

    window.closeEditProfileModal = function closeEditProfileModal(modalTarget = defaultModalId, redirectUrl = null) {
      const modal = resolveElement(modalTarget);
      if (!modal) return;

      const dialog = modal.querySelector('[role="dialog"]');
      if (!dialog) return;

      dialog.classList.remove('opacity-100', 'scale-100');
      dialog.classList.add('opacity-0', 'scale-95');

      const onTransitionEnd = () => {
        dialog.removeEventListener('transitionend', onTransitionEnd);
        modal.classList.add('hidden');
        modal.style.display = 'none';
        enableScroll();

        document.removeEventListener('keydown', state.keydownHandler);
        modal.removeEventListener('click', state.clickHandler);

        if (state.previousActiveElement && typeof state.previousActiveElement.focus === 'function') {
          state.previousActiveElement.focus({ preventScroll: true });
        }
      };

      dialog.addEventListener('transitionend', onTransitionEnd, { once: true });
    };

    document.addEventListener('DOMContentLoaded', () => {
      const modal = document.getElementById(defaultModalId);
      if (!modal) return;

      openEditProfileModal(modal);
  });
})();
</script>
@endif
@endpush
