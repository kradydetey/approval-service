<?php

use App\Http\Controllers\ApprovalRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => 'approval-service',
        'status' => 'ok',
        'message' => 'Approval workflow service is running.',
        'endpoints' => [
            'health' => '/health',
            'ready' => '/ready',
            'approval_requests' => '/api/v1/workspaces/{workspace_id}/approval-requests',
        ],
    ]);
});

Route::middleware(['approval.auth'])->group(function (): void {
    Route::get('/health', fn () => response()->json(['status' => 'ok']));
    Route::get('/ready', fn () => response()->json(['status' => 'ready']));

    Route::prefix('/api/v1/workspaces/{workspace_id}/approval-requests')->group(function (): void {
        Route::post('/', [ApprovalRequestController::class, 'store']);
        Route::get('/', [ApprovalRequestController::class, 'index']);
        Route::get('/{request_id}', [ApprovalRequestController::class, 'show']);
        Route::post('/{request_id}/approve', [ApprovalRequestController::class, 'approve']);
        Route::post('/{request_id}/reject', [ApprovalRequestController::class, 'reject']);
        Route::post('/{request_id}/cancel', [ApprovalRequestController::class, 'cancel']);
    });
});
