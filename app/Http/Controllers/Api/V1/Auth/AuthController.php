<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\Api\V1\Admin\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::with('tenant')
            ->where('email', $request->validated('email'))
            ->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Account is disabled.',
                'code' => 'ACCOUNT_DISABLED',
            ], 403);
        }

        if ($user->tenant && $user->tenant->isSuspended()) {
            return response()->json([
                'message' => 'Tenant is suspended.',
                'code' => 'TENANT_SUSPENDED',
            ], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $token = $user->createToken('cms-api', ['*'], now()->addDays(7))->plainTextToken;

        return response()->json([
            'token' => $token,
            'tokenType' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('tenant');

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out.',
        ]);
    }

    public function stopImpersonation(Request $request, RecordAuditLogAction $auditLog): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if (! $token || ! $request->user()->tokenCan('impersonate')) {
            return response()->json([
                'message' => 'Current session is not an impersonation token.',
                'code' => 'NOT_IMPERSONATING',
            ], 400);
        }

        $auditLog('impersonation.stopped', $request->user(), [
            'token_name' => $token->name,
        ], $request->user(), $request->user()->tenant_id);

        $token->delete();

        return response()->json([
            'message' => 'Impersonation session stopped.',
        ]);
    }
}
