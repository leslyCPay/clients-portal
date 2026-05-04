<?php

namespace App\Otp;

use SadiqSalau\LaravelOtp\Contracts\OtpInterface as Otp;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class UserLoginOtp implements Otp
{
    public function __construct(
        protected string $email
    ) {}

    public function process()
    {
        $user = User::where('email', $this->email)->firstOrFail();

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user'         => $user,
            'access_token' => $token,
        ];
    }
}
