@extends('layouts.app')
@section('title','Inventory')
@section('content')
<div class="flex justify-between mb-6"><h1 class="text-3xl font-bold">Inventory</h1><a href="{{ route('owner.ingredients.create') }}" class="rounded-xl bg-kofi-green px-5 py-3 font-bold text-white hover:bg-kofi-green-dark">Add Ingredient</a></div>
<div class="rounded-2xl bg-white p-5 shadow overflow-x-auto"><table class="w-full text-sm"><thead><tr class="text-left text-slate-500"><th>Ingredient</th><th>Unit</th><th>Stock</th><th>Minimum</th><th>Status</th></tr></thead><tbody>@foreach($ingredients as $ingredient)<tr class="border-t"><td class="py-3 font-semibold">{{ $ingredient->name }}</td><td>{{ $ingredient->unit }}</td><td class="{{ (float)($ingredient->inventory->quantity??0)<= (float)$ingredient->minimum_stock?'text-rose-600 font-bold':'' }}">{{ number_format((float)($ingredient->inventory->quantity??0),3) }}</td><td>{{ number_format($ingredient->minimum_stock,3) }}</td><td>{{ $ingredient->is_active?'Active':'Inactive' }}</td></tr>@endforeach</tbody></table>{{ $ingredients->links() }}</div>
@endsection
