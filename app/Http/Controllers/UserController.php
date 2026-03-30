<?php

namespace App\Http\Controllers;


use App\Models\Pets;
use App\Models\TokenReset;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Support\Facades\Validator;


class UserController extends Controller
{

    public function Register(Request $request)
    {
        $Mail=new EmailController();

        $validator = Validator::make($request->all(),[
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users|max:255',
            'phone' => 'required|digits:11|unique:users',
            'password' => 'required|min:8|regex:/^(?=.*[A-Z])(?=.*\d).+$/',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()],400);
        }

        $user = User::create([
            'name' =>  $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
        ]);

        $pets = $user->pets;

        $pets = $pets->map(function ($adoption) {
            return [
                'id' => $adoption->id,
                'name' => $adoption->name,
                'breed' => $adoption->breed,
                'type' => $adoption->type,
                'gender' => $adoption->gender,
                'birth_date' => $adoption->birth_date,
                'file_path' => asset($adoption->file_path),
                'image_path' => asset($adoption->image_path),
            ];
        });

        $Mail->send($user->email);

        return response()->json(['message' => 'Registration successful','pet'=>$pets ?? null ,'user' => $user], 200); // Return success message and user data

    }

    public function verification(Request $request)
    {
        $OTP=TokenReset::where('otp',$request->input('otp'))->first();

        if($OTP)
        {
            if(Carbon::now()->diffInMinutes($OTP->updated_at) <= 10)
            {
                $user = User::where('email',$OTP->email)->first();
                $pets = $user->pets;
                $pets = $pets->map(function ($adoption) {
                    return [
                        'id' => $adoption->id,
                        'name' => $adoption->name,
                        'breed' => $adoption->breed,
                        'type' => $adoption->type,
                        'gender' => $adoption->gender,
                        'birth_date' => $adoption->birth_date,
                        'file_path' => asset($adoption->file_path),
                        'image_path' => asset($adoption->image_path),
                    ];
                });
                $user->markEmailAsVerified();
                $OTP->delete();

                $token = $user->createToken('auth_token')->accessToken;

                return response()->json(['verified' => true ,'uesr'=>$user,'pet'=>$pets ?? null,'token'=>$token]);
            }
            else
            {
                return response()->json(['message'=>'OTP is expired','verified' => false]);
            }
        }
        else
        {
            return response()->json(['message'=>'Wrong OTP','verified' => false]);
        }


    }

    public function SetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|min:8|regex:/^(?=.*[A-Z])(?=.*\d).+$/',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422); // 422 is the status code for validation errors
        }

        $OTP=TokenReset::where('otp',$request->input('otp'))->first();

        if(Carbon::now()->diffInMinutes($OTP->updated_at) <= 10)
        {
            $user = User::where('email',$OTP->email)->first();
            $user->password=Hash::make($request->input('password'));
            $user->save();
            $OTP->delete();
            return response("Set Password");
        }
        else
        {
            return response('Not Valid',404);
        }
    }


    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            $pets = $user->pets;

            $pets = $pets->map(function ($adoption) {
                return [
                    'id' => $adoption->id,
                    'name' => $adoption->name,
                    'breed' => $adoption->breed,
                    'type' => $adoption->type,
                    'gender' => 'Dog',
                    'birth_date' => date('d-m-Y', strtotime($adoption->birth_date)),
                    'file_path' => asset($adoption->file_path),
                    'image_path' => asset($adoption->image_path),
                ];
            });

            if ($user->hasVerifiedEmail()) {
                $token = $user->createToken('auth_token')->accessToken;
                return response()->json([
                    'verified' => $token,
                    'user'=>$user,
                    'pet'=>$pets,
                    'exist' => true
                ]);
            } else {
                return response()->json([
                    'verified' => null,
                    'user'=>$user,
                    'pet'=>$pets,
                    'exist' => true
                ]);
            }
        } else {
            return response()->json([
                'exist' => false
            ]);
        }
    }

    public function profile()
    {
        return response([
            'email' => Auth::user()->email,
            'name' => Auth::user()->name,
            'phone' => Auth::user()->phone,
        ]);
    }

        public function updateName(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name'=>'required'
        ]);

        $user->name = $request->input('name');
        $user->updated_at= NOW() ;
        $user->save();

        return['result'=>'Done'];

    }

    public function updatePassword(Request $request)
    {

        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|min:8|regex:/^(?=.*[A-Z])(?=.*\d).+$/',
        ]);

        $user = Auth::user();

        if(!Hash::check($request->old_password, Auth::user()->password)){
            return['result'=>'Wrong Password'];
        }

        $user->password = Hash::make($request->input('new_password'));
        $user->updated_at= NOW() ;
        $user->save();

        return['result'=>'Done'];

    }

    public function updatePhone(Request $request)
    {

        $request->validate([
            'phone' => ['min:11','max:11'],
        ]);

        $user = Auth::user();

        if(!Hash::check($request->password, Auth::user()->password)){
            return['result'=>'Wrong Password'];
        }

        $user->phone = $request->phone;
        $user->updated_at= NOW() ;
        $user->save();

        return['result'=>'Done'];

    }

    public function logout()
    {
        Auth::user()->token()->revoke();
        return response(['message' => 'Logged out successfully']);

    }

    public function drop()
    {
        $user=Auth::user();

        $user->token()->revoke();

        $user->delete();

        return['result'=>'Done'];
    }

}
