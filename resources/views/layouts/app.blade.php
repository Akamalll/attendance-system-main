<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'ICT Field Cepu'))</title>

    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

    <style>body{font-family:'Inter',sans-serif}</style>
</head>
<body class="min-h-screen relative overflow-x-hidden bg-white">

{{-- Background --}}
@if (in_array(request()->route()->getName(), ['login', 'register']))
  <div class="fixed inset-0 -z-10 bg-center bg-cover" style="background-image:url('{{ asset('image/image_1.jpg') }}')">
    <div class="absolute inset-0" style="backdrop-filter:blur(0.1px)"></div>
    <div class="absolute inset-0 bg-gradient-to-br from-white/90 via-blue-50/80 to-red-50/80"></div>
  </div>
            @elseif (!in_array(request()->route()->getName(), ['tasks.create', 'tasks.show']))
  <div class="fixed inset-0 -z-10 bg-center bg-cover" style="background-image:url('{{ asset('image/2f62a9e4e4228410b9e75c7048295b5b.jpg') }}')">
    <div class="absolute inset-0" style="backdrop-filter:blur(0.1px)"></div>
    <div class="absolute inset-0 bg-gradient-to-br from-white/90 via-blue-50/80 to-red-50/80"></div>
  </div>
@endif

@php $authNav = in_array(request()->route()->getName(), ['login','register']); @endphp

@if (!request()->is('presence*'))
<nav class="bg-white border-b-2 border-blue-200 shadow-lg {{ $authNav ? 'mb-0' : 'mb-8' }} animate__animated animate__fadeInDown">
  <div class="mx-auto max-w-7xl flex items-center justify-between w-full py-4 px-6">
    {{-- Left label --}}
    <span class="text-2xl font-extrabold text-blue-700 animate__animated animate__fadeIn">Work Progress Report</span>

    <div class="flex items-center gap-6">
      @auth
      <div class="flex items-center gap-3">
        {{-- User badge --}}
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white text-gray-900 shadow">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M5.121 17.804A13.937 13.937 0 0112 15c2.314 0 4.457.524 6.379 1.45M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
          <span class="text-sm font-medium">{{ Auth::user()->name }}</span>
        </div>

        <form action="{{ route('logout') }}" method="POST" data-confirm="Are you sure you want to log out?" class="m-0">
          @csrf
          <button type="submit"
            class="relative inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white font-bold text-sm
                   shadow transition duration-200 overflow-hidden focus:outline-none">
            <span class="absolute inset-0 bg-red-600"></span>
            <span class="absolute inset-0 bg-red-700 opacity-0 hover:opacity-100 transition-opacity duration-200"></span>
            <span class="relative z-10">Logout</span>
            <svg xmlns="http://www.w3.org/2000/svg" class="relative z-10 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>
            </svg>
          </button>
        </form>
      </div>
      @endauth

      <img src="{{ asset('image/pep-x-nobg.png') }}" alt="Pertamina" class="h-10">
    </div>
  </div>
</nav>
@endif

{{-- Flash message --}}
@if (session('status'))
  <div class="px-6 md:px-8">
    <div class="mx-auto mt-4 max-w-3xl rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700 shadow-sm">
      {{ session('status') }}
    </div>
  </div>
@endif

{{-- Page content --}}
<main class="relative z-10">
  @yield('content')
</main>

{{-- Shared scripts --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
  // logout confirmation
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', e => {
      const msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!confirm(msg)) e.preventDefault();
    });
  });
});
</script>

@stack('scripts')
</body>
</html>
