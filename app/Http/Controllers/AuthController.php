<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Mail\OtpCodeMail;
use Validator;

class AuthController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['login','register','verifyOtp','resendOtp']]);
    }

    public function register()
    {
        $validator = Validator::make(request()->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors()->toJson(), 400);
        }

        $user = new User;
        $user->name = request()->name;
        $user->email = request()->email;
        $user->password = bcrypt(request()->password);
        $user->save();

        return response()->json($user, 201);
    }

    /*public function login()
    {
        $credentials = request(['email', 'password']);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json(['message' => 'Credenciales inválidas'], 401);
        }

        $user = auth('api')->user();

        // Si el usuario tiene 2FA activado
        if ($user->is_2fa_enabled) {
            $otp = rand(100000, 999999);
            $user->otp_code = $otp;
            $user->otp_expires_at = now()->addMinutes(5);
            $user->save();

            Mail::to($user->email)->send(new OtpCodeMail($otp));

            return response()->json([
                'needs_otp' => true,
                'email' => $user->email
            ]);
        }

        return $this->respondWithToken($token);
    }*/

    public function login()
    {
        $credentials = request(['email', 'password']);
        $otpInput = request('otp_code');

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json(['message' => 'Credenciales inválidas'], 401);
        }

        $user = auth('api')->user();

        // Si el usuario tiene 2FA habilitado
        if ($user->is_2fa_enabled) {

            // Si el código no ha sido enviado aún, o no se envió en el request
            if (!$otpInput) {
                // Generar y enviar nuevo OTP
                $otp = rand(100000, 999999);
                $user->otp_code = $otp;
                $user->otp_expires_at = now()->addMinutes(5);
                $user->save();

                Mail::to($user->email)->send(new OtpCodeMail($otp));

                return response()->json([
                    'needs_otp' => true,
                    'email' => $user->email
                ]);
            }

            // Si se envió el OTP, validarlo
            if ($user->otp_code !== $otpInput || now()->gt($user->otp_expires_at)) {
                return response()->json(['message' => 'Código OTP inválido o expirado'], 400);
            }

            // Limpiar OTP una vez validado
            $user->otp_code = null;
            $user->otp_expires_at = null;
            $user->save();
        }

        return $this->respondWithToken($token);
    }

    public function verifyOtp()
    {
        $data = request()->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6'
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        if ($user->otp_code !== $data['otp'] || now()->greaterThan($user->otp_expires_at)) {
            return response()->json(['message' => 'Código OTP inválido o expirado'], 400);
        }

        // Limpiar OTP
        $user->otp_code = null;
        $user->otp_expires_at = null;
        $user->save();

        $token = auth('api')->login($user);

        return $this->respondWithToken($token);
    }

    public function resendOtp()
    {
        $data = request()->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        $otp = rand(100000, 999999);
        $user->otp_code = $otp;
        $user->otp_expires_at = now()->addMinutes(5);
        $user->save();

        Mail::to($user->email)->send(new OtpCodeMail($otp));

        return response()->json(['success' => true, 'message' => 'Código reenviado correctamente']);
    }

    public function me()
    {
        return response()->json(auth('api')->user());
    }

    public function list()
    {
        $users = User::all();
        return response()->json(["users" => $users]);
    }

    public function logout()
    {
        auth()->logout();
        return response()->json(['message' => 'Successfully logged out']);
    }

    public function refresh()
    {
        return $this->respondWithToken(auth()->refresh());
    }

    protected function respondWithToken($token)
    {
        $permissions = auth("api")->user()->getAllPermissions()->map(function($perm) {
            return $perm->name;
        });

        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => auth('api')->factory()->getTTL() * 60,
            "user" => [
                "id" => auth('api')->user()->id,
                "name" => auth('api')->user()->name,
                "surname" => auth('api')->user()->surname,
                // "avatar" => auth('api')->user()->avartar,
                "email"=> auth('api')->user()->email,
                "carnet"=> auth('api')->user()->carnet,
                "mobile"=> auth('api')->user()->mobile,
                "address"=> auth('api')->user()->address,
                "gender"=> auth('api')->user()->gender,
                "roles" => auth('api')->user()->getRoleNames(),
                "permissions" => $permissions,
                "is_2fa_enabled" => auth('api')->user()->is_2fa_enabled,
                "subjects_updated_for_cycle" => auth('api')->user()->subjects_updated_for_cycle
            ],
        ]);
    }
}
