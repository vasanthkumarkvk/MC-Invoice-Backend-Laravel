<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Models\OtpVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use App\Helpers\WhatsAppHelper;
use Illuminate\Support\Facades\Log;   // <-- ADD THIS LINE

class AuthController extends Controller
{
 // 1. Request OTP (step 1)
public function requestOtp(Request $request)
{
    $request->validate([
        'mobile' => 'required|string',
    ]);
    $existingUser = User::where('mobile', $request->mobile)->first();
    if ($existingUser && !is_null($existingUser->password)) {
        throw ValidationException::withMessages([
            'mobile' => 'Mobile already registered. Please login.',
        ]);
    }
    $otp = random_int(100000, 999999);
    $expiresAt = Carbon::now()->addMinute();
    OtpVerification::where('mobile', $request->mobile)->delete();
    OtpVerification::create([
        'mobile' => $request->mobile,
        'otp' => $otp,
        'expires_at' => $expiresAt,
        'is_used' => false,
    ]);
    $sent = WhatsAppHelper::sendOtp($request->mobile, $otp);

    if (!$sent) {
        Log::warning('WhatsApp OTP sending failed', ['mobile' => $request->mobile]);
    }
    return response()->json([
        'message' => $sent ? 'OTP sent to your WhatsApp number' : 'Unable to send OTP, please try again later',
        'expires_in' => 60,
    ]);
}




    // 2. Verify OTP & Register (step 2)
 public function register(Request $request)
{
    $request->validate([
        'mobile' => 'required|string',
        'otp' => 'required|string|size:6',
    ]);

    // Validate OTP
    $otpRecord = OtpVerification::where('mobile', $request->mobile)
        ->where('otp', $request->otp)
        ->where('is_used', false)
        ->first();

    if (!$otpRecord) {
        throw ValidationException::withMessages(['otp' => 'Invalid OTP']);
    }
    if (Carbon::now()->gt($otpRecord->expires_at)) {
        throw ValidationException::withMessages(['otp' => 'OTP expired']);
    }

    $otpRecord->update(['is_used' => true]);

    // Check if user already exists
    $existingUser = User::where('mobile', $request->mobile)->first();

    if ($existingUser) {
        // User exists but has no password? -> redirect to profile completion
        if (is_null($existingUser->password)) {
            $token = $existingUser->createToken('auth_token')->plainTextToken;
            return response()->json([
                'message' => 'Profile incomplete. Please complete your profile.',
                'requires_profile_completion' => true,
                'user' => $existingUser,
                'access_token' => $token,
            ], 200);
        } else {
            throw ValidationException::withMessages([
                'mobile' => 'Mobile already registered. Please login.',
            ]);
        }
    }

    // New user: create company + user with no password
    $company = Company::create([
        'name' => 'Company_' . $request->mobile,
        'mobile' => $request->mobile,
        'max_users' => 3,
        'status' => 'active',
    ]);

    $user = User::create([
        'name' => 'User_' . $request->mobile,
        'mobile' => $request->mobile,
        'password' => null,
        'company_id' => $company->id,
        'role' => 'admin',
    ]);

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'message' => 'OTP verified. Please complete your profile.',
        'requires_profile_completion' => true,
        'user' => $user,
        'company' => $company,
        'access_token' => $token,
    ], 201);
}

public function completeProfile(Request $request)
{
    $user = $request->user();

    // Prevent re‑completion if profile already done
    if (!is_null($user->password)) {
        return response()->json(['message' => 'Profile already completed.'], 400);
    }

    $request->validate([
        // User fields
        'first_name'            => 'required|string|max:255',
        'last_name'             => 'nullable|string|max:255',
        'username'              => 'required|email|unique:users,email,' . $user->id,
        'password'              => 'required|string|min:6|confirmed',

        // Company fields
        'domain'                => 'required|string|max:255|unique:companies,domain,' . $user->company_id,
        'currency'              => 'required|string|size:3',
        'business_address'      => 'required|string',
        'city'                  => 'required|string|max:100',
        'state'                 => 'required|string|max:100',
        'pincode'               => 'required|string|max:20',
    ]);

    // Combine first and last name
    $fullName = trim($request->first_name . ' ' . $request->last_name);

    // Update user
    $user->name  = $fullName;
    $user->email = $request->username;
    $user->password = Hash::make($request->password);
    $user->save();

    // Update company
    $company = $user->company;
    $company->domain   = $request->domain;
    $company->currency = $request->currency;
    $company->address  = $request->business_address;
    $company->city     = $request->city;
    $company->state    = $request->state;
    $company->pincode  = $request->pincode;
    // Optionally also save other fields like gstin, pan, etc. if present
    $company->save();

    return response()->json([
        'message' => 'Profile completed successfully.',
        'user'    => $user,
        'company' => $company,
    ]);
}





    // Login with mobile + password
 public function login(Request $request)
{
    $request->validate([
        'mobile' => 'required|string',
        'password' => 'sometimes|string',
        'otp' => 'sometimes|string|size:6',
    ]);

    $user = User::with('company')->where('mobile', $request->mobile)->first();

    if (!$user) {
        throw ValidationException::withMessages([
            'mobile' => ['User not found. Please register first.'],
        ]);
    }

    // ----- Password login -----
    if ($request->filled('password')) {
        if (is_null($user->password)) {
            throw ValidationException::withMessages([
                'password' => ['You have not set a password yet. Please login with OTP to set your password.'],
            ]);
        }

        if (!Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Incorrect password.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            
            'role' => $user->role,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    // ----- OTP login -----
    if ($request->filled('otp')) {
        $otpRecord = OtpVerification::where('mobile', $request->mobile)
            ->where('otp', $request->otp)
            ->where('is_used', false)
            ->first();

        if (!$otpRecord) {
            throw ValidationException::withMessages(['otp' => 'Invalid OTP']);
        }
        if (Carbon::now()->gt($otpRecord->expires_at)) {
            throw ValidationException::withMessages(['otp' => 'OTP expired']);
        }

        $otpRecord->update(['is_used' => true]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = [
          
            'role' => $user->role,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ];

        if (is_null($user->password)) {
            $response['message'] = 'You have no password set. Use /set-password to create one.';
        }

        return response()->json($response);
    }

    throw ValidationException::withMessages([
        'login' => ['Provide either password or OTP.'],
    ]);
}





    // Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }

    // Get authenticated user
    public function me(Request $request)
    {
        return response()->json($request->user()->load('company'));
    }

    // Admin: add new user (manager/user) – max 3 users per company
    public function addUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|unique:users,mobile',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:manager,user',
        ]);

        $company = $request->user()->company;

        if (!$company->canAddUser()) {
            return response()->json(['message' => 'Maximum 3 users per company reached'], 403);
        }

        $user = User::create([
            'name' => $request->name,
            'mobile' => $request->mobile,
            'password' => Hash::make($request->password),
            'company_id' => $company->id,
            'role' => $request->role,
        ]);

        return response()->json(['user' => $user, 'message' => 'User added successfully'], 201);
    }
}