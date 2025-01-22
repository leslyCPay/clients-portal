<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;


class PasswordController extends Controller
{
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:7|confirmed',
        ]);

        $user = Auth::user();
        Log::info('Authenticated user:', ['user' => $user]);

        if (!$user) {
            return response()->json(['message' => 'User not authenticated'], 401);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['success' => true, 'message' => 'Password changed successfully']);
    }

    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {

            //var_dump($validator->errors());
            return response()->json(['message' => 'The given data was invalid.', 'errors' => 'Email not registered in our database.'], 422);
        }

        Log::info('Forgot password request for email: ' . $request->email);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? response()->json(['success' => true, 'message' => __($status)])
            : response()->json(['message' => __($status)], 500);
    }

    public function resetPassword(Request $request)
    {
        Log::info('Reset password request received', $request->all());

        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'password' => 'required|min:7|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();

        if ($validator->fails()) {
            return response()->json(['message' => 'The given data was invalid.', 'errors' => $validator->errors()], 422);
        }

        $request->email = strtolower($request->email);

        // Find the password reset token
        $tokenRecord = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$tokenRecord || !Hash::check($request->token, $tokenRecord->token)) {
            return response()->json(['message' => 'Invalid token.'], 400);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation','token'),
            function ($user, $password) use ($request) {
                $user->password = Hash::make($password);
                $user->save();

                // Delete the token after successful password reset
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['success' => true, 'message' => __($status)])
            : response()->json(['message' => __($status)], 500);
    }

}
