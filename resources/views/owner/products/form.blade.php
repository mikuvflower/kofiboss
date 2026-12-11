@extends('layouts.app')
@section('title','Product')
@section('content')
<div class="max-w-2xl rounded-2xl bg-white p-6 shadow"><h1 class="text-2xl font-bold mb-6">{{ $product->exists?'Edit':'Add' }} Product</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists?route('owner.products.update',$product):route('owner.products.store') }}" class="grid sm:grid-cols-2 gap-4">@csrf @if($product->exists)@method('PUT')@endif
<input name="name" value="{{ old('name',$product->name) }}" placeholder="Product name" required class="rounded-xl border-slate-300 px-4 py-3">
<input name="sku" value="{{ old('sku',$product->sku) }}" placeholder="SKU" required class="rounded-xl border-slate-300 px-4 py-3">
<select name="category_id" class="rounded-xl border-slate-300 px-4 py-3"><option value="">No category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$product->category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select>
<input type="number" step="0.01" name="base_price" value="{{ old('base_price',$product->base_price) }}" placeholder="Base price" required class="rounded-xl border-slate-300 px-4 py-3">
<textarea name="description" placeholder="Description" class="sm:col-span-2 rounded-xl border-slate-300 px-4 py-3">{{ old('description',$product->description) }}</textarea>
<input type="file" name="image" accept="image/*" class="sm:col-span-2">
<label class="flex gap-2"><input type="checkbox" name="is_available" value="1" @checked(old('is_available',$product->is_available))>Available</label><label class="flex gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$product->is_active ?? true))>Active</label>
<button class="sm:col-span-2 min-h-12 rounded-xl bg-kofi-green text-white font-bold hover:bg-kofi-green-dark">Save Product</button></form></div>
@endsection
