<?php

namespace App\Http\Controllers;

use App\Models\FunMate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class FunMateController extends Controller
{
   public function offerService(Request $request)
   {
       $validator = Validator::make($request->all(),[
           'funmateID' => 'required',
           'latitude' => 'required',
           'longitude' => 'required'
       ]);

       if ($validator->fails()) {
           return response()->json(['errors' => $validator->errors()]);
       }

       $funMate=FunMate::create([
           'funmateID'=>Auth::user()->id,
           'latitude'=>$request->input('latitude'),
           'longitude'=>$request->input('longitude')
       ]);
   }

   public function offers(Request $request)
   {
       $offer=FunMate::where('funmatrID',Auth::user()->id)->first;

       if($offer->status='pending')
       {
           return response()->json($offer);
       }
       else
       {
           return response('No Mates Now');
       }
   }

}
