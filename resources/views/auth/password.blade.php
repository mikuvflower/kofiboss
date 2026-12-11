@extends('layouts.app')
@section('title','Change Password')
@section('content')
<div class="max-w-lg rounded-2xl bg-white p-6 shadow">
<h1 class="text-2xl font-bold mb-6">Change Password</h1>
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">@csrf @method('PUT')
<input type="password" name="current_password" placeholder="Current password" required class="w-full rounded-xl border-slate-300 px-4 py-3">
<input type="password" name="password" placeholder="New password" required class="w-full rounded-xl border-slate-300 px-4 py-3">
<input type="password" name="password_confirmation" placeholder="Confirm new password" required class="w-full rounded-xl border-slate-300 px-4 py-3">
<button class="rounded-xl bg-kofi-green text-white px-5 py-3 font-bold hover:bg-kofi-green-dark">Update Password</button>
</form></div>
@endsection
