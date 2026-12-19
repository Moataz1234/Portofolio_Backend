<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'totalTenants' => Tenant::count(),
            'activeTenants' => Tenant::where('status', TenantStatus::ACTIVE)->count(),
            'suspendedTenants' => Tenant::where('status', TenantStatus::SUSPENDED)->count(),
            'totalUsers' => User::count(),
            'totalProjects' => Project::withoutGlobalScopes()->count(),
            'totalMessages' => ContactMessage::withoutGlobalScopes()->count(),
        ]);
    }
}
