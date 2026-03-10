<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGatewayPriorityRequest;
use App\Models\Gateway;
use Illuminate\Http\JsonResponse;

class GatewayController extends Controller
{
    public function index(): JsonResponse
    {
        $gateways = Gateway::ordered()->get();

        return response()->json($gateways);
    }

    public function toggle(Gateway $gateway): JsonResponse
    {
        $gateway->update(['is_active' => !$gateway->is_active]);

        $status = $gateway->is_active ? 'activated' : 'deactivated';

        return response()->json([
            'message' => "Gateway {$status} successfully.",
            'gateway' => $gateway,
        ]);
    }

    public function updatePriority(UpdateGatewayPriorityRequest $request, Gateway $gateway): JsonResponse
    {
        $gateway->update(['priority' => $request->validated('priority')]);

        return response()->json([
            'message' => 'Gateway priority updated successfully.',
            'gateway' => $gateway,
        ]);
    }
}
