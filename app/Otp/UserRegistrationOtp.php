<?php

namespace App\Otp;

use SadiqSalau\LaravelOtp\Contracts\OtpInterface as Otp;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserRegistrationOtp implements Otp
{
    /**
     * Initiates the OTP with user detail
     *
     * @param string $firstname
     * @param string $lastname
     * @param string $email
     * @param string $password
     */
    public function __construct(
        protected string $firstname,
        protected string $lastname,
        protected string $email,
        protected string $phone,
        protected string $password
    ) {
    }
    /**
     * Processes the Otp
     *
     * @return mixed
     */
    public function process()
    {
        /** @var User */
        $user = User::unguarded(function () {
            return User::create([
                'first_name'             => $this->firstname,
                'last_name'              => $this->lastname,
                'email'                 => $this->email,
                'phone'                 => $this->phone,
                'password'              => Hash::make($this->password),
                'email_verified_at'     => now(),
            ]);
        });

        event(new Registered($user));

        //Auth::login($user);

        return [
            'user' => $user
        ];
    }
}
