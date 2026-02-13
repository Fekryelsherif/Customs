<?php


namespace App\Http\Controllers\Api\Importer;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ImporterAuthController extends Controller
{

public function register(Request $request)
{
$validated = $request->validate([
'name' => 'required|string|max:50',
'user_name' => 'required|string|unique:users,user_name',
'password' => 'required|min:6|confirmed',
]);

$validated['password'] = Hash::make($validated['password']);
$validated['type'] = 'importer'; // المستورد فقط يسجل نفسه

$user = User::create($validated);

return response()->json([
'message' => 'تم التسجيل بنجاح',
'user' => $user
]);
}

public function login(Request $request)
{
    $request->validate([
   'user_name' => 'required|string',
    'password' => 'required'
    ]);

    $user = User::where('user_name', $request->user_name)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
    return response()->json(['message' => 'بيانات الدخول غير صحيحة'], 401);
    }

    // توليد Token جديد
    $token = $user->createToken('api_token')->plainTextToken;

    return response()->json([
    'message' => 'تم تسجيل الدخول بنجاح',
    'token' => $token,
    'user' => $user
    ]);
}

public function logout(Request $request)
{
    $request->user()->tokens()->delete();

    return response()->json(['message' => 'تم تسجيل الخروج بنجاح']);
}
}