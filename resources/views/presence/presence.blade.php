@extends('layouts.app')

@section('title', 'ICT Field Cepu')

@section('content')
<!-- Font Awesome for avatar icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<script src="https://cdn.tailwindcss.com"></script>

<style>
  /* Mirror the camera feed without flipping overlays */
  #videoMirror { transform: scaleX(-1); }
  .corner { position:absolute; width:60px; height:60px; border:6px solid #fff; }
  .corner.tl{ top:1rem; left:1rem; border-right:0;border-bottom:0;border-radius:.85rem 0 0 0;}
  .corner.tr{ top:1rem; right:1rem; border-left:0;border-bottom:0;border-radius:0 .85rem 0 0;}
  .corner.bl{ bottom:1rem; left:1rem; border-right:0;border-top:0;border-radius:0 0 0 .85rem;}
  .corner.br{ bottom:1rem; right:1rem; border-left:0;border-top:0;border-radius:0 0 .85rem 0;}
  .scanline{ position:absolute; left:1rem; right:1rem; height:2px; background:rgba(255,255,255,.9); box-shadow:0 0 12px rgba(255,255,255,.9); }
  .scanline.animate{ animation:sweep 2.4s linear infinite; }
  @keyframes sweep{ 0%{ top:1rem } 100%{ top:calc(100% - 1rem) } }
  .nice-scroll{ scrollbar-width:thin; scrollbar-color:#64748b transparent; }
  .nice-scroll::-webkit-scrollbar{ width:8px; height:8px }
  .nice-scroll::-webkit-scrollbar-thumb{ background:#64748b; border-radius:9999px }
</style>

<div class="h-screen overflow-hidden bg-white text-black">
  <!-- Initial blocking overlay while models/camera load -->
  <div id="loadingOverlay" class="fixed inset-0 z-[100] grid place-items-center bg-black/70">
    <div class="text-white text-2xl sm:text-3xl font-semibold tracking-wide">LOADING...</div>
  </div>
  <!-- Toast notifications (top-right) -->
  <div id="toastContainer" class="fixed top-6 right-6 z-50"></div>
  <!-- LEBAR CONTAINER DIBESARKAN -->
  <div class="max-w-[90rem] mx-auto p-4 sm:p-6 lg:p-8 h-full">
    <!-- JARAK GRID DIBESARKAN -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 h-full items-stretch">

      {{-- Left (col-span-5): Camera + description --}}
      <section class="lg:col-span-5 bg-white rounded-2xl border border-neutral-200 shadow-xl overflow-hidden flex flex-col h-full">
        <div class="p-5">
          <div class="flex items-start gap-3">
            <img src="{{ asset('image/pep-x-nobg.png') }}" alt="PEPC" class="h-8 w-auto mt-1">
            <div class="flex flex-col">
              <h1 class="text-lg sm:text-xl font-semibold leading-tight">Face Recognition Attendance System</h1>
              <p class="mt-0.5 sm:mt-1 text-xs text-neutral-600 leading-tight">Real-time attendance system powered by face recognition.</p>
            </div>
          </div>
        </div>

        <div class="relative mx-6 mb-3 aspect-[5/4] bg-black/90 rounded-xl overflow-hidden">
          <video id="videoMirror" autoplay playsinline muted class="w-full h-full object-cover"></video>
          <!-- Debug landmarks canvas overlay (disabled by default) -->
          <canvas id="debugCanvas" class="absolute inset-0 w-full h-full" style="transform: scaleX(-1); display:none"></canvas>
          <div class="pointer-events-none absolute inset-0">
            <div class="corner tl"></div><div class="corner tr"></div>
            <div class="corner bl"></div><div class="corner br"></div>
            <div class="scanline animate"></div>
          </div>
        </div>
        <!-- Brief instructions below the camera -->
        <p class="px-6 -mt-1 mb-2 text-xs text-neutral-600 leading-snug">
          Face the camera directly. Remove masks or glasses. Attendance will be recorded automatically.
        </p>

        <div class="px-6 pb-4 space-y-2">
          <div class="flex flex-col sm:flex-row gap-2">
            <div id="namaInput" class="flex-1 px-3 py-2 text-sm rounded-md bg-white text-neutral-700 border border-neutral-300 flex items-center justify-between">
              <span id="inlineStatus" class="text-xs text-neutral-600">Face Check: center your face</span>

            </div>
          </div>
          <!-- Pipeline stepper -->
          <div id="pipelineSteps" class="w-full mt-1 grid grid-cols-4 gap-2 text-[11px]">
            <div id="step-models" class="px-2 py-1 text-xs leading-tight text-center flex items-center justify-center rounded border border-neutral-300 bg-neutral-50 text-neutral-600">System & Camera Check</div>
            <div id="step-spoof" class="px-2 py-1 text-xs leading-tight text-center flex items-center justify-center rounded border border-neutral-300 bg-neutral-50 text-neutral-600">Face Check</div>
            <div id="step-embed" class="px-2 py-1 text-xs leading-tight text-center flex items-center justify-center rounded border border-neutral-300 bg-neutral-50 text-neutral-600">Processing Face</div>
            <div id="step-match" class="px-2 py-1 text-xs leading-tight text-center flex items-center justify-center rounded border border-neutral-300 bg-neutral-50 text-neutral-600">Identify Name</div>
          </div>
          <!-- Box status/hint terintegrasi di dalam #namaInput -->
        </div>

        <!-- Deskripsi dipindah ke bawah kamera (lihat atas) -->
      </section>

      {{-- Right (col-span-7): Activity logs + table + employee list --}}
      <section class="lg:col-span-7 bg-white rounded-2xl border border-neutral-200 shadow-xl overflow-hidden flex flex-col h-full">
        <div class="px-8 pt-8">
          <h2 class="text-2xl sm:text-3xl font-semibold">Activity Log</h2>
          <div class="text-sm text-neutral-600 mt-1">Current time: <span id="clock" class="font-mono font-semibold">--:--:--</span></div>

          {{-- Tabs --}}
          <div class="mt-5 border-b-2 border-neutral-300 pb-1">
            <nav class="flex w-full text-sm" id="tabsNav">
              <button data-mode="all" class="flex-1 py-3 text-neutral-600 hover:text-neutral-800 text-center relative">All</button>
              <button data-mode="today" class="flex-1 py-3 text-black font-semibold text-center relative">
                Today
                <span class="absolute left-0 right-0 -bottom-[1px] h-[2px] bg-neutral-800"></span>
              </button>
              <button data-mode="stats" class="flex-1 py-3 text-neutral-600 hover:text-neutral-800 text-center relative">Attendance Stats</button>
              <button data-mode="employees" class="flex-1 py-3 text-neutral-600 hover:text-neutral-800 text-center relative">Employee List</button>
              <button data-mode="late" class="flex-1 py-3 text-neutral-600 hover:text-neutral-800 text-center relative">Late Arrivals</button>
            </nav>
          </div>
        </div>

        <div id="totalContainer" class="px-8 pt-5 text-sm">
          <span id="totalLabel">Total Attendance Today</span> : <span id="totalValue" class="font-semibold">0</span>
        </div>

        <!-- Employees panel (hidden by default) -->
        <div id="employeesPanel" class="px-8 pt-4 pb-2 hidden">
          <ul id="employeesList" class="space-y-3 max-h-[40vh] overflow-auto nice-scroll pr-1"></ul>
          <div id="employeesEmpty" class="text-neutral-500 text-sm hidden">No employees have checked in today.</div>
        </div>

        <!-- Statistics panel (hidden by default) -->
        <div id="statsPanel" class="px-8 pt-4 pb-2 hidden">
          <div class="h-64 sm:h-72 md:h-80 lg:h-96">
            <canvas id="statsChart"></canvas>
          </div>
        </div>

        <!-- Table panel -->
        <div id="tablePanel" class="px-8 pb-8 pt-4 flex-1 overflow-auto min-h-0">
          <div class="overflow-x-auto nice-scroll">
            <table class="w-full text-sm border border-neutral-200">
              <thead id="logHead" class="bg-neutral-50 text-xs"></thead>
              <tbody id="logBody" class="text-xs"></tbody>
            </table>
          </div>
        </div>
      </section>

    </div>
  </div>
</div>

<div
  id="inactiveModal"
  class="fixed inset-0 z-[120] hidden items-center justify-center bg-black/70 px-4 focus:outline-none"
  aria-hidden="true"
>
  <div
    class="w-full max-w-md rounded-3xl bg-white px-7 py-8 text-center shadow-[0_20px_60px_rgba(30,41,59,0.35)]"
    role="dialog"
    aria-modal="true"
    aria-labelledby="inactiveModalTitle"
  >
    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-rose-100 text-rose-500">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4m0 4h.01M4.93 19.07a10 10 0 1114.14 0 10 10 0 01-14.14 0z" />
      </svg>
    </div>
    <h2 id="inactiveModalTitle" class="mt-4 text-xl font-semibold text-slate-900">Account Not Active</h2>
    <p class="mt-3 text-sm text-slate-600">
      The account for
      <span id="inactiveModalName" class="font-semibold text-slate-900">this user</span>
      is not active yet. Please contact your administrator to activate the account.
    </p>
    <p id="inactiveModalMessage" class="mt-3 hidden text-xs text-slate-500 leading-relaxed"></p>
    <button
      type="button"
      data-inactive-modal-close
      class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
    >
      Close
    </button>
  </div>
</div>

<!-- ONNX Runtime and Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/onnxruntime-web/dist/ort.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- Modular presence client (use asset() to respect app URL base) -->
<script type="module" src="{{ asset('js/modules/presence/main.js') }}"></script>
@endsection
