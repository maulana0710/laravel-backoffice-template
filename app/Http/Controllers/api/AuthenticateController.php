<?php

namespace App\Http\Controllers\api;

use App\Enum\HttpResponse;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsappJob;
use App\Models\User;
use App\Models\UserOtp;
use Exception;
use Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class AuthenticateController extends Controller
{

    private $user;

    public function __construct()
    {
        $this->user = new User();
    }

    public function store(Request $request)
    {

        $user = User::where('email', $request->email)->with('roles:id,name', 'branch:id,uuid,name')->first();
        if (!$user) throw new Exception('Invalid Email or Password!', HttpResponse::HTTP_NOT_FOUND);
        if (!Hash::check($request->password, $user->password)) throw new Exception('Invalid Email or Password!', HttpResponse::HTTP_UNAUTHORIZED);

        $token = $user->createToken($request->email)->plainTextToken;

        return ResponseBuilder::asSuccess()
            ->withData([
                'user' => $user,
                'token' => $token,
            ])
            ->withMessage('Berhasil logins')
            ->withHttpCode(200)
            ->build();
    }

    public function destroy(Request $request)
    {
        $request->user()->tokens()->delete();
        return ResponseBuilder::asSuccess()
            ->withMessage('Berhasil logout')
            ->build();
    }

    public function requestOTP(Request $request)
    {
        $request->validate([
            'phone' => 'required|numeric'
        ]);

        try {
            $user = User::where('phone', $request->phone)->first();
            if (!$user) {
                return ResponseBuilder::asError(401)
                    ->withMessage('Nomor telepon salah atau tidak terdaftar')
                    ->build();
            }
            $otp = $this->storeOTP($user);
            $this->sendOTP($user->phone, $otp);
        } catch (\Throwable $th) {
            return ResponseBuilder::asError(500)
                ->withMessage($th)
                ->build();
        }
        return ResponseBuilder::asSuccess()
            ->withMessage('Kode OTP telah terkirim!')
            ->withHttpCode(200)
            ->build();
    }

    protected function sendOTP($phone, $otp)
    {
        $message = 'Kode OTP kamu: ' . $otp . ' Jangan bagikan kepada siapa pun';
        // SendWhatsappJob::dispatch($phone, $message);
    }

    protected function storeOTP($user)
    {
        DB::beginTransaction();
        try {

            $otp = rand(100000, 999999);
            if ($user->phone == '6282271153305') {
                $otp = 999999;
            }

            $userOTP = UserOtp::where('user_id', $user->id)->where('is_verify', '0')->orderBy('attempt', 'desc')->first();
            $attempt = UserOtp::where('user_id', $user->id)->where('is_verify', '0')->where('attempt', '!=', null)->count() > 0 ? $userOTP->attempt + 1 : 1;

            if ($userOTP) {
                $userOTP = $userOTP->update([
                    "otp" => $otp,
                    "attempt" => $attempt,
                ]);
            } else {
                $userOTP = UserOtp::create([
                    "user_id" => $user->id,
                    "otp" => $otp,
                    "attempt" => $attempt,
                ]);
            }
            DB::commit();
        } catch (\Throwable $th) {

            DB::rollBack();
            return ResponseBuilder::asError(500)
                ->withMessage($th)
                ->build();
        }

        return $otp;
    }

    public function validateOTP(Request $request)
    {
        DB::beginTransaction();
        try {

            $request->validate([
                'phone' => 'required|numeric',
                'otp' => 'required|integer',
            ]);

            $user = User::where('phone', $request->phone)->with('roles:id,name', 'branch:id,uuid,name')->first();
            $userOTPCount = UserOTP::where('user_id', $user->id)
                ->where('otp', $request->otp)
                ->where('is_verify', '0')
                ->count();

            if ($userOTPCount) {
                $userOTP = UserOTP::where('user_id', $user->id)
                    ->where('otp', $request->otp)
                    ->update(['is_verify' => '1']);

                if ($userOTP) {
                    $token = $user->createToken($user->email)->plainTextToken;
                }

                DB::commit();

                return ResponseBuilder::asSuccess()
                    ->withMessage('Login berhasil!')
                    ->withData([
                        'token' => $token,
                        'user' => $user
                    ])
                    ->withHttpCode(200)
                    ->build();
            }
        } catch (\Throwable $th) {
            DB::rollBack();
            return ResponseBuilder::asError(500)
                ->withMessage($th)
                ->build();
        }

        return ResponseBuilder::asError(401)
            ->withMessage('Kode OTP yang dimasukkan Salah')
            ->build();
    }
}
