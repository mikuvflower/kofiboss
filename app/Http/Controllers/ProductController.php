<?php
namespace App\Http\Controllers;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products=Product::with('category')->when($request->search,fn($q,$s)=>$q->where('name','like',"%$s%"))->latest()->paginate(20);
        return view('owner.products.index',compact('products'));
    }
    public function create(){ return view('owner.products.form',['product'=>new Product,'categories'=>Category::where('is_active',true)->get()]); }
    public function store(Request $request)
    {
        $data=$request->validate(['name'=>'required|max:150','sku'=>'required|max:50|unique:products,sku','category_id'=>'nullable|exists:categories,id','description'=>'nullable','base_price'=>'required|numeric|min:0','is_available'=>'boolean','is_active'=>'boolean','image'=>'nullable|image|max:2048']);
        $data['is_available']=$request->boolean('is_available'); $data['is_active']=$request->boolean('is_active');
        if($request->hasFile('image')) $data['image']=$request->file('image')->store('products','public');
        Product::create($data);
        return redirect()->route('owner.products.index')->with('success','Product created.');
    }
    public function edit(Product $product){ return view('owner.products.form',['product'=>$product,'categories'=>Category::where('is_active',true)->get()]); }
    public function update(Request $request,Product $product)
    {
        $data=$request->validate(['name'=>'required|max:150','sku'=>'required|max:50|unique:products,sku,' . $product->id,'category_id'=>'nullable|exists:categories,id','description'=>'nullable','base_price'=>'required|numeric|min:0','is_available'=>'boolean','is_active'=>'boolean','image'=>'nullable|image|max:2048']);
        $data['is_available']=$request->boolean('is_available'); $data['is_active']=$request->boolean('is_active');
        if($request->hasFile('image')) $data['image']=$request->file('image')->store('products','public');
        $product->update($data);
        return redirect()->route('owner.products.index')->with('success','Product updated.');
    }
    public function destroy(Product $product){ $product->update(['is_active'=>false,'is_available'=>false]); return back()->with('success','Product deactivated.'); }
}
