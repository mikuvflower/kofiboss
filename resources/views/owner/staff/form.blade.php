@extends('layouts.app')
@section('title','Staff Account')
@section('content')
<div class="max-w-lg rounded-2xl bg-white p-6 shadow"><h1 class="text-2xl font-bold mb-6">{{ $staff->exists?'Edit':'Add' }} Staff</h1>
<form method="POST" action="{{ $staff->exists?route('owner.staff.update',$staff):route('owner.staff.store') }}" class="space-y-4">@csrf @if($staff->exists)@method('PUT')@endif
<input name="name" value="{{ old('name',$staff->name) }}" placeholder="Name" required class="w-full rounded-xl border-slate-300 px-4 py-3"><input type="email" name="email" value="{{ old('email',$staff->email) }}" placeholder="Email" required class="w-full rounded-xl border-slate-300 px-4 py-3">
<input type="password" name="password" placeholder="{{ $staff->exists?'New password (optional)':'Password' }}" class="w-full rounded-xl border-slate-300 px-4 py-3"><input type="password" name="password_confirmation" placeholder="Confirm password" class="w-full rounded-xl border-slate-300 px-4 py-3">
<label class="block">Account access
<select name="access_level" required class="mt-1 w-full rounded-xl border-slate-300 px-4 py-3">
<option value="staff" @selected(old('access_level', $staff->is_manager ? 'manager' : 'staff') === 'staff')>Staff</option>
<option value="manager" @selected(old('access_level', $staff->is_manager ? 'manager' : 'staff') === 'manager')>Manager — review and approve/reject void requests</option>
</select></label>
<label class="flex gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$staff->is_active ?? true))>Active</label><button class="w-full min-h-12 rounded-xl bg-kofi-green text-white font-bold hover:bg-kofi-green-dark">Save Account</button></form></div>
@endsection
