@extends('layouts.app')
@section('title','Ingredient')
@section('content')
<div class="max-w-2xl rounded-2xl bg-white p-6 shadow"><h1 class="text-2xl font-bold mb-6">{{ $ingredient->exists?'Edit':'Add' }} Ingredient</h1>
<form method="POST" action="{{ $ingredient->exists?route('owner.ingredients.update',$ingredient):route('owner.ingredients.store') }}" class="grid sm:grid-cols-2 gap-4">@csrf @if($ingredient->exists)@method('PUT')@endif
<input name="name" value="{{ old('name',$ingredient->name) }}" placeholder="Name" required class="rounded-xl border-slate-300 px-4 py-3"><input name="sku" value="{{ old('sku',$ingredient->sku) }}" placeholder="SKU" required class="rounded-xl border-slate-300 px-4 py-3">
<input name="category" value="{{ old('category',$ingredient->category) }}" placeholder="Category" class="rounded-xl border-slate-300 px-4 py-3"><select name="unit" required class="rounded-xl border-slate-300 px-4 py-3">@foreach(['pcs','ml','L','g','kg'] as $unit)<option value="{{ $unit }}" @selected(old('unit',$ingredient->unit)===$unit)>{{ $unit }}</option>@endforeach</select>
<input type="number" step="0.001" name="minimum_stock" value="{{ old('minimum_stock',$ingredient->minimum_stock) }}" placeholder="Minimum stock" required class="rounded-xl border-slate-300 px-4 py-3"><input type="number" step="0.01" name="cost_per_unit" value="{{ old('cost_per_unit',$ingredient->cost_per_unit) }}" placeholder="Cost per unit" required class="rounded-xl border-slate-300 px-4 py-3">
@if(!$ingredient->exists)<input type="number" step="0.001" name="opening_stock" value="0" placeholder="Opening stock" class="sm:col-span-2 rounded-xl border-slate-300 px-4 py-3">@endif
<label class="sm:col-span-2 flex gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$ingredient->is_active ?? true))>Active</label><button class="sm:col-span-2 min-h-12 rounded-xl bg-kofi-green text-white font-bold hover:bg-kofi-green-dark">Save Ingredient</button></form></div>
@endsection
