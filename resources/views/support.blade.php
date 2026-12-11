@extends('layouts.app')
@section('title', 'Support · Kofiboss')
@section('page-heading', 'Support')
@section('content')
<div class="mx-auto max-w-3xl">
    <h1 class="text-2xl font-semibold">Kofiboss support</h1>
    <p class="mt-1 text-sm text-kofi-muted">Quick guidance for common point-of-sale tasks.</p>
    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        <a href="{{ route('pos') }}" class="rounded-xl border border-kofi-line bg-white p-5 hover:border-kofi-green"><h2 class="font-semibold">Make a sale</h2><p class="mt-2 text-sm text-kofi-muted">Choose items, customize drinks, review the ticket, and confirm payment.</p></a>
        <a href="{{ route('receipts.index') }}" class="rounded-xl border border-kofi-line bg-white p-5 hover:border-kofi-green"><h2 class="font-semibold">Find a receipt</h2><p class="mt-2 text-sm text-kofi-muted">Search transaction history by receipt number and print a receipt.</p></a>
        <a href="{{ route('shifts.index') }}" class="rounded-xl border border-kofi-line bg-white p-5 hover:border-kofi-green"><h2 class="font-semibold">Manage the cash drawer</h2><p class="mt-2 text-sm text-kofi-muted">Open a shift, record paid-in or paid-out cash, then close and reconcile it.</p></a>
        <a href="{{ route('voids.index') }}" class="rounded-xl border border-kofi-line bg-white p-5 hover:border-kofi-green"><h2 class="font-semibold">Request a void</h2><p class="mt-2 text-sm text-kofi-muted">Submit an eligible transaction with a reason for owner review.</p></a>
    </div>
    <div class="mt-5 rounded-xl border border-kofi-green bg-white p-5">
        <h2 class="font-semibold text-kofi-green">Install Kofiboss on a desktop</h2>
        <p class="mt-2 text-sm text-kofi-muted">In Chrome or Edge, choose the Install option in the address bar or browser menu. This installed app is online-only and still requires the Laravel server. Installation requires HTTPS or localhost.</p>
    </div>
    <a href="{{ asset('downloads/Kofiboss-Android.apk') }}" download
        class="mt-5 block rounded-xl border border-kofi-green bg-white p-5 hover:bg-emerald-50">
        <h2 class="font-semibold text-kofi-green">Download Android app (APK)</h2>
        <p class="mt-2 text-sm text-kofi-muted">The Android app requires a connection to the Laravel server. Connect your phone to the same Wi-Fi and use the PC's Wi-Fi IP address, not localhost.</p>
    </a>
</div>
@endsection
