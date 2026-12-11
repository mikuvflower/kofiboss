@extends('layouts.app')
@section('title','Staff Accounts')
@section('content')
<div class="flex justify-between mb-6"><h1 class="text-3xl font-bold">Team Accounts</h1><a href="{{ route('owner.staff.create') }}" class="rounded-xl bg-kofi-green px-5 py-3 font-bold text-white hover:bg-kofi-green-dark">Add Account</a></div>
<div class="rounded-2xl bg-white p-5 shadow">@foreach($staff as $person)<div class="flex justify-between border-b py-3"><div><b>{{ $person->name }}</b><div class="text-sm text-slate-500">{{ $person->email }} · {{ $person->is_manager ? 'Manager' : 'Staff' }}{{ $person->is_active ? '' : ' · Inactive' }}</div></div><a href="{{ route('owner.staff.edit',$person) }}" class="text-kofi-green-dark font-semibold">Edit</a></div>@endforeach{{ $staff->links() }}</div>
@endsection
