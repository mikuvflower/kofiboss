<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#188b4a"><link rel="manifest" href="{{ asset('manifest.json') }}"><title>Sign in - Kofiboss</title><script>window.KofibossServiceWorkerUrl = @json(asset('service-worker.js'));</script>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="min-h-screen bg-kofi-canvas flex items-center justify-center p-4">
<main class="w-full max-w-md rounded-3xl bg-white p-8 shadow-2xl">
    <div class="text-3xl font-bold text-kofi-green mb-2">Kofiboss</div>
    <p class="text-slate-500 mb-8">Point of Sale & Inventory</p>
    @if($errors->any())<div class="mb-5 rounded-xl bg-rose-50 text-rose-700 p-3 text-sm">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ route('login.submit') }}" class="space-y-5">@csrf
        <label class="block"><span class="text-sm font-semibold">Email</span><input type="email" name="email" value="{{ old('email') }}" required class="mt-2 w-full rounded-xl border-slate-300 px-4 py-3"></label>
        <label class="block"><span class="text-sm font-semibold">Password</span><input type="password" name="password" required class="mt-2 w-full rounded-xl border-slate-300 px-4 py-3"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded">Remember me</label>
        <button class="w-full rounded-xl bg-kofi-green hover:bg-kofi-green-dark px-5 py-3 font-bold text-white">Sign in</button>
    </form>
    <button id="install-app" type="button" hidden
        class="mt-4 w-full rounded-xl border border-kofi-green px-5 py-3 font-semibold text-kofi-green hover:bg-emerald-50">
        Install desktop app
    </button>
    <p class="mt-3 text-center text-xs text-kofi-muted">On Chrome or Edge, use the Install option in the address bar or browser menu. Installation requires HTTPS or localhost, and Kofiboss still needs the server connection to operate.</p>
    <a href="{{ asset('downloads/Kofiboss-Android.apk') }}" download
        class="mt-4 block rounded-xl border border-kofi-line px-5 py-3 text-center text-sm font-semibold text-kofi-green hover:bg-emerald-50">
        Download Android app (APK)
    </a>
    <p class="mt-2 text-center text-xs text-kofi-muted">Connect your phone to the same Wi-Fi and use the PC's Wi-Fi IP address (not localhost).</p>
</main></body></html>
