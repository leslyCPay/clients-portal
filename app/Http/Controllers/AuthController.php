<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use App\Models\User;
use Illuminate\Support\Facades;


use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Notification;

use SadiqSalau\LaravelOtp\Facades\Otp;
use Illuminate\Http\JsonResponse;

use App\Otp\UserRegistrationOtp;
use App\Otp\UserLoginOtp;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use App\Notifications\LoginOtpNotification;



class AuthController extends Controller
{

    private $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('api.base_url');
    }

    public function register(Request $request)
    {

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name' => $validatedData['name'],
            'email' => $validatedData['email'],
            'password' => Hash::make($validatedData['password']),
        ]);

        return response()->json(['message' => 'User created successfully', 'user' => $user], 201);
    }


    public function login(Request $request)
    {

        $request->validate(['email' => 'required|email', 'password' => 'required|string',]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['message' => 'Email is not registered in our Database.'], 401);
        }

        if (!Hash::check($request->password, $user->password)){
            return response()->json(['message' => 'Wrong password'], 401);
        }


        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['access_token' => $token, 'token_type' => 'Bearer']);
    }


    /**
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     */
    public function validateUser(Request $request)
    {
        //get email and verify if exists on intermediate DB & on this DB
        // Check if the user exists in the current DB
        $userExists = User::where('email', $request->email)->exists();
        if ($userExists) {
            return response()->json(['message' => 'User already exists.'], 409);
        }

        $client = HttpClient::create();


        $response = $client->request('GET', $this->baseUrl . "/insuredsexists?email=" . $request->email);

        if ($response->getStatusCode() == 200) {

            $otp = Otp::identifier($request->email)->send(
                new UserRegistrationOtp(
                    firstname: $request->firstname,
                    lastname: $request->lastname,
                    email: $request->email,
                    phone: $request->phone,
                    password: $request->password
                ),
                Notification::route('mail', $request->email)
            );

            return __($otp['status']);

        } else {

            return response()->json(['message' => 'Email not registered in our database.'], 404);
        }
    }


    public function requestLoginOtp(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $otp = Otp::identifier($request->email)->send(
            new UserLoginOtp(email: $request->email),
            Notification::route('mail', $request->email)
        );

        return response()->json(['message' => 'OTP sent to your email.']);
    }


    public function verifyLoginOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|string',
        ]);

        $result = Otp::identifier($request->email)->attempt($request->otp);

        if ($result['status'] !== Otp::OTP_PROCESSED) {  // ← was OTP_MATCHED
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        return response()->json([
            'access_token' => $result['result']['access_token'],
            'user'         => $result['result']['user'],
        ]);
    }

}
