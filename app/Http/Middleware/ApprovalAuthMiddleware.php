<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApprovalAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspaceId = $request->header('X-Workspace-Id');
        $userId = $request->header('X-User-Id');
        $actionsHeader = $request->header('X-User-Actions', '');

        if (empty($workspaceId) || empty($userId)) {
            return response()->json([
                'message' => 'Missing approval auth headers.',
            ], 401);
        }

        $actions = array_values(array_filter(array_map('trim', explode(',', $actionsHeader))));

        $request->attributes->set('workspace_id', $workspaceId);
        $request->attributes->set('user_id', $userId);
        $request->attributes->set('user_actions', $actions);

        return $next($request);
    }
}
