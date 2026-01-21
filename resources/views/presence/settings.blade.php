@extends('layouts.dashboard')

@section('title', 'Presence Settings')

@section('content')
<section class="space-y-4">
    <article class="overflow-hidden rounded-3xl border border-blue-100 bg-white shadow-sm">
        <div class="space-y-6 px-5 py-6 md:px-7">
            <header class="flex flex-col gap-1">
                <h1 class="text-2xl font-semibold text-blue-900">Presence Settings</h1>
                <p class="text-sm text-slate-600">
                    Configure the late threshold and timezone used by the presence kiosk.
                </p>
            </header>

            @if(session('success'))
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                    <ul class="space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('presence.settings.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                <section class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Late Threshold</span>
                        <input
                            type="time"
                            name="late_threshold"
                            value="{{ old('late_threshold', $formValues['late_threshold']) }}"
                            required
                            class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200"
                        />
                        <span class="text-xs text-slate-500">
                            Check-ins after this time are marked as late.
                        </span>
                    </label>

                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Timezone</span>
                        <select
                            name="timezone"
                            class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200"
                        >
                            @php
                                $tzOptions = [
                                    'Asia/Jakarta' => 'WIB (Asia/Jakarta)',
                                    'Asia/Makassar' => 'WITA (Asia/Makassar)',
                                    'Asia/Jayapura' => 'WIT (Asia/Jayapura)',
                                ];
                                $selectedTz = old('timezone', $formValues['timezone']);
                            @endphp
                            @foreach($tzOptions as $value => $label)
                                <option value="{{ $value }}" @selected($selectedTz === $value)>{{ $label }}</option>
                            @endforeach
                            @if(!array_key_exists($selectedTz, $tzOptions))
                                <option value="{{ $selectedTz }}" selected>{{ $selectedTz }}</option>
                            @endif
                        </select>
                        <span class="text-xs text-slate-500">
                            Used for kiosk timestamps and attendance reports.
                        </span>
                    </label>
                </section>

                <div class="flex items-center justify-end">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1"
                    >
                        Save Settings
                    </button>
                </div>
            </form>
        </div>
    </article>

    <article class="overflow-hidden rounded-3xl border border-blue-100 bg-white shadow-sm">
        <div class="grid gap-6 px-5 py-6 md:grid-cols-2 md:px-7">
            <section class="space-y-3">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-blue-700">Quick Diagnostics</h2>
                <p class="text-sm text-slate-600">
                    Run a quick check to ensure the kiosk endpoints are reachable from the browser you are using now.
                </p>
                <div class="space-y-3">
                    <button
                        type="button"
                        data-presence-action="embeddings"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-emerald-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200"
                    >
                        Check Registered Faces
                    </button>
                    <button
                        type="button"
                        data-presence-action="today"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-blue-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200"
                    >
                        Preview Today&rsquo;s Attendance
                    </button>
                    <a
                        href="{{ route('presence.presence') }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200"
                    >
                        Open Presence Kiosk
                    </a>
                </div>
                <p class="text-xs text-slate-500" data-presence-status>
                    No diagnostics have been run yet.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-700">Operational Notes</h2>
                <ul class="space-y-2 text-sm text-slate-600">
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        Presence photos come from each ICT user profile. Make sure every user has a clear face photo.
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        Face embeddings are cached in the kiosk browser. Refresh the kiosk after updating photo data.
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        The API endpoints below can be used for integrations or troubleshooting.
                    </li>
                </ul>
                <div class="space-y-2 rounded-2xl border border-slate-200 bg-slate-50/60 p-4 text-xs font-mono text-slate-600">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded bg-blue-100 px-2 py-0.5 text-blue-700">GET</span>
                        <span>{{ route('presence.embeddings') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded bg-blue-100 px-2 py-0.5 text-blue-700">GET</span>
                        <span>{{ route('presence.today') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded bg-blue-100 px-2 py-0.5 text-blue-700">GET</span>
                        <span>{{ route('presence.all') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded bg-green-100 px-2 py-0.5 text-green-700">POST</span>
                        <span>{{ route('presence.mark') }}</span>
                    </div>
                </div>
            </section>
        </div>
    </article>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const statusEl = document.querySelector('[data-presence-status]');
    const buttons = document.querySelectorAll('[data-presence-action]');
    const endpoints = {
        embeddings: '{{ route('presence.embeddings') }}',
        today: '{{ route('presence.today') }}',
    };

    function setStatus(message, tone = 'muted') {
        if (!statusEl) return;
        statusEl.textContent = message;
        statusEl.style.color = tone === 'error'
            ? '#dc2626'
            : (tone === 'success' ? '#047857' : '#475569');
    }

    buttons.forEach((button) => {
        button.addEventListener('click', async () => {
            const action = button.getAttribute('data-presence-action');
            const endpoint = endpoints[action];
            if (!endpoint) return;

            const originalLabel = button.textContent;
            button.disabled = true;
            button.textContent = 'Checking...';
            setStatus('Running diagnostics...', 'muted');

            try {
                const response = await fetch(endpoint, { credentials: 'same-origin' });
                if (!response.ok) {
                    throw new Error(`Endpoint responded with status ${response.status}`);
                }

                const payload = await response.json();
                if (action === 'embeddings') {
                    const total = Array.isArray(payload) ? payload.length : 0;
                    setStatus(`Embeddings endpoint OK. ${total} registered face${total === 1 ? '' : 's'} detected.`, total > 0 ? 'success' : 'muted');
                } else if (action === 'today') {
                    const total = Array.isArray(payload) ? payload.length : 0;
                    setStatus(`Today's attendance endpoint OK. Returned ${total} entr${total === 1 ? 'y' : 'ies'}.`, 'success');
                } else {
                    setStatus('Endpoint responded successfully.', 'success');
                }
            } catch (error) {
                console.error(error);
                setStatus(error?.message || 'Unable to reach the endpoint.', 'error');
            } finally {
                button.disabled = false;
                button.textContent = originalLabel;
            }
        });
    });
});
</script>
@endpush
