@extends('layouts.app')
@section('title','Products')
@section('content')
<div class="flex justify-between mb-6"><h1 class="text-3xl font-bold">Products</h1><a href="{{ route('owner.products.create') }}" class="rounded-xl bg-kofi-green px-5 py-3 font-bold text-white hover:bg-kofi-green-dark">Add Product</a></div>
<div class="rounded-2xl bg-white p-5 shadow overflow-x-auto"><table class="w-full text-sm"><thead><tr class="text-left text-slate-500"><th>Name</th><th>SKU</th><th>Category</th><th>Price</th><th>Status</th><th></th></tr></thead><tbody>@foreach($products as $product)<tr class="border-t"><td class="py-3 font-semibold">{{ $product->name }}</td><td>{{ $product->sku }}</td><td>{{ $product->category?->name }}</td><td>₱{{ number_format($product->base_price,2) }}</td><td>{{ $product->is_active?'Active':'Inactive' }}</td><td class="text-right"><a href="{{ route('owner.products.edit',$product) }}" class="text-kofi-green-dark font-semibold">Edit</a></td></tr>@endforeach</tbody></table>{{ $products->links() }}</div>
@endsection
