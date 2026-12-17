<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginCustomerRequest;
use App\Http\Requests\RegisterCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Language;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    public function login(LoginCustomerRequest $request)
    {
        $user = User::where('email', $request->email)->first();
        if (empty($user) || ! Hash::check($request->password, $user->password)) {
            $e = ValidationException::withMessages([
                'message' => ['The provided credentials are incorrect.'],
            ]);

            return response($e->errors(), 401);
        }

        if ($user->status === UserStatus::Inactive->value) {
            $e = ValidationException::withMessages([
                'message' => ['This customer is not active, please contact us to ractivate.'],
            ]);

            return response($e->errors(), 401);
        }

        return response()->json([CustomerResource::make($user->customer), $user->createToken($request->device_name)->plainTextToken]);
    }

    public function register(RegisterCustomerRequest $request)
    {
        $user = User::where('email', $request->email)->first();
        if (empty($user)) {
            $password = Hash::make($request->password);
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'status' => UserStatus::Active->value,
                'password' => Hash::make($request->password),
            ]);
            Customer::create([
                'user_id' => $user->id,
                'gender' => $request->gender ?? 'M',
                // 'is_subscribed_in_newsletter' => false,
                'prefered_language_id' => Language::default()->id,
                'prefered_country_id' => Country::default()->id,
                'prefered_currency' => Currency::default()->id,
                // 'residence_id' => Country::where('iso2', 'EG')->first()->id, // to be changed once updated from student
                'phone_code' => $request->phone_code ?? null,
                'phone_number' => $request->phone_number ?? null,
            ]);
        } elseif ($user && ! Hash::check($request->password, $user->password)) {
            $e = ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);

            return response($e->errors(), 401);
        }

        return response()->json([CustomerResource::make($user->customer), $user->createToken($request->device_name)->plainTextToken]);
    }

    public function signOut(Request $request)
    {
        $user = auth('sanctum')->user();
        $user->currentAccessToken()->delete();

        return response()->json(['Signed Out Successfully'], 200);
    }

    public function signOutAll(Request $request)
    {
        $user = auth('sanctum')->user();
        $user->tokens()->delete();

        return response()->json(['Signed Out Successfully From all devices'], 200);
    }
}
