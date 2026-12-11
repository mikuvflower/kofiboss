<?php
namespace App\Http\Controllers;
use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\StockAdjustment;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(){ $ingredients=Ingredient::with('inventory')->latest()->paginate(30); return view('owner.ingredients.index',compact('ingredients')); }
    public function create(){ return view('owner.ingredients.form',['ingredient'=>new Ingredient]); }
    public function store(Request $request)
    {
        $data=$request->validate(['name'=>'required|max:150','sku'=>'required|max:50|unique:ingredients,sku','category'=>'nullable|max:100','unit'=>'required|in:pcs,ml,L,g,kg','minimum_stock'=>'required|numeric|min:0','cost_per_unit'=>'required|numeric|min:0','is_active'=>'boolean','opening_stock'=>'nullable|numeric|min:0']);
        $opening=(float)($data['opening_stock']??0); unset($data['opening_stock']);
        $data['is_active']=$request->boolean('is_active');
        $ingredient=Ingredient::create($data);
        Inventory::create(['ingredient_id'=>$ingredient->id,'quantity'=>$opening,'last_movement_at'=>$opening?now():null]);
        return redirect()->route('owner.ingredients.index')->with('success','Ingredient created.');
    }
    public function edit(Ingredient $ingredient){ return view('owner.ingredients.form',compact('ingredient')); }
    public function update(Request $request,Ingredient $ingredient)
    {
        $data=$request->validate(['name'=>'required|max:150','sku'=>'required|max:50|unique:ingredients,sku,' . $ingredient->id,'category'=>'nullable|max:100','unit'=>'required|in:pcs,ml,L,g,kg','minimum_stock'=>'required|numeric|min:0','cost_per_unit'=>'required|numeric|min:0','is_active'=>'boolean']);
        $data['is_active']=$request->boolean('is_active'); $ingredient->update($data);
        return redirect()->route('owner.ingredients.index')->with('success','Ingredient updated.');
    }
    public function destroy(Ingredient $ingredient){ $ingredient->update(['is_active'=>false]); return back()->with('success','Ingredient deactivated.'); }
    public function stock(Request $request,Ingredient $ingredient,InventoryService $service)
    {
        $data=$request->validate(['type'=>'required|in:stock_in,damage,expired,spoiled,correction,other','quantity'=>'required|numeric','reason'=>'required|string|min:3|max:1000']);
        $change=(float)$data['quantity'];
        if(in_array($data['type'],['damage','expired','spoiled'],true)) $change=-abs($change);
        $service->adjust($ingredient,$change,$request->user()->id,$data['type'],$data['reason']);
        StockAdjustment::create(['ingredient_id'=>$ingredient->id,'user_id'=>$request->user()->id,'type'=>$data['type'],'quantity'=>abs($change),'reason'=>$data['reason']]);
        return back()->with('success','Stock adjustment recorded.');
    }
}
