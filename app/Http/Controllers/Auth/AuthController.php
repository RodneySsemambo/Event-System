<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\ClientProfile;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\WelcomeUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
                'role'     => $data['role'],
                'status'   => 'active',
            ]);

            if ($data['role'] === 'client') {
                ClientProfile::create([
                    'user_id'          => $user->id,
                    'phone'            => $data['phone'] ?? null,
                    'default_location' => $data['default_location'] ?? null,
                ]);
            }

            if ($data['role'] === 'provider') {
                ProviderProfile::create([
                    'user_id'             => $user->id,
                    'category_id'         => $data['category_id'],
                    'business_name'       => $data['business_name'],
                    'location'            => $data['location'],
                    'verification_status' => 'unverified',
                    'availability_status' => 'available',
                ]);
            }

            return $user;
        });

        // Optional: keep Spatie in sync with the role column
        // if (\Spatie\Permission\Models\Role::where('name', $data['role'])->exists()) {
        //     $user->assignRole($data['role']);
        // }

        $user->notify(new WelcomeUser($user));

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'user'  => $this->userPayload($user),
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => ['This account is not active.'],
            ]);
        }

        // Revoke old tokens? Optional: uncomment to allow one device at a time
        // $user->tokens()->delete();

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'user'  => $this->userPayload($user),
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing([
            'clientProfile',
            'providerProfile.category',
            'providerProfile.portfolioItems',
        ]);

        return [
            'id'               => $user->id,
            'name'             => $user->name,
            'email'            => $user->email,
            'role'             => $user->role,
            'status'           => $user->status,
            'client_profile'   => $user->clientProfile,
            'provider_profile' => $user->providerProfile,
        ];
    }
}
