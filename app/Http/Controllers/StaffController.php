<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index(){ $staff=User::where('role','staff')->latest()->paginate(20); return view('owner.staff.index',compact('staff')); }
    public function create(){ return view('owner.staff.form',['staff'=>new User]); }
    public function store(Request $request)
    {
        $data=$request->validate([
            'name'=>'required|max:150',
            'email'=>'required|email|unique:users,email',
            'password'=>'required|min:8|confirmed',
            'access_level'=>'required|in:staff,manager',
            'is_active'=>'boolean',
        ]);
        User::create([
            'name'=>$data['name'],
            'email'=>$data['email'],
            'password'=>Hash::make($data['password']),
            'role'=>'staff',
            'is_manager'=>$data['access_level']==='manager',
            'is_active'=>$request->boolean('is_active'),
        ]);
        return redirect()->route('owner.staff.index')->with('success','Staff account created.');
    }
    public function edit(User $staff){ abort_unless($staff->role==='staff',404); return view('owner.staff.form',compact('staff')); }
    public function update(Request $request,User $staff)
    {
        abort_unless($staff->role==='staff',404);
        $data=$request->validate([
            'name'=>'required|max:150',
            'email'=>'required|email|unique:users,email,' . $staff->id,
            'password'=>'nullable|min:8|confirmed',
            'access_level'=>'required|in:staff,manager',
            'is_active'=>'boolean',
        ]);
        $staff->name=$data['name'];
        $staff->email=$data['email'];
        $staff->is_manager=$data['access_level']==='manager';
        $staff->is_active=$request->boolean('is_active');
        if(!empty($data['password'])) $staff->password=Hash::make($data['password']);
        $staff->save();
        return redirect()->route('owner.staff.index')->with('success','Staff account updated.');
    }
    public function destroy(User $staff){ abort_unless($staff->role==='staff',404); $staff->update(['is_active'=>false]); return back()->with('success','Staff account deactivated.'); }
}
