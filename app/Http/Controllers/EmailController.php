<?php

namespace App\Http\Controllers;

use App\Mail\Verification;
use App\Models\TokenReset;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class EmailController extends Controller
{
    public function send(Request $request)
    {
        $mail = $request->input('email');
        $otp = mt_rand(100000, 999999);

        try {
            $existingToken = TokenReset::where('email', $mail)->first();

            if ($existingToken) {
                $existingToken->update(['otp' => $otp]);
            } else {
                TokenReset::create(['email' => $mail, 'otp' => $otp]);
            }

            Mail::to($mail)->send(new Verification($otp));
            return response()->json(['message' => 'OTP sent successfully'], 200);
        } catch (QueryException $e) {
            // Handle database query exception
            return response()->json(['error' => 'Failed to send OTP'], 500);
        } catch (\Exception $e) {
            // Handle other exceptions
            return response()->json(['error' => 'An error occurred'], 500);
        }
    }


    public function resend(Request $request)
    {
        $mail = $request->input('email');
        $email = TokenReset::where('email', $mail)->first();
        $otp = mt_rand(100000, 999999);

        if ($email) {
            // Update existing record with new OTP
            $email->otp = $otp;
            $email->save();
        } else {
            // Create a new record with the email and OTP
            $this->send($request);
            return response()->json(['message' => 'OTP resent successfully'], 200);
        }

        // Send email with the new OTP
        Mail::to($mail)->send(new Verification($otp));

        return response()->json(['message' => 'OTP resent successfully'], 200);
    }

}
