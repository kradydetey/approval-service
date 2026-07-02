<?php

namespace App\Http\Controllers;

use App\Services\ApprovalRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalRequestController extends Controller
{
    public function __construct(private readonly ApprovalRequestService $service)
    {
    }

    public function store(Request $request, string $workspace_id): JsonResponse
    {
        $this->assertAction($request, 'approval:create');

        $data = $request->validate([
            'sourceType' => ['required', 'string', 'in:publication,scenario,edit,external'],
            'sourceId' => ['required', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'reviewerUserIds' => ['nullable', 'array'],
            'reviewerUserIds.*' => ['string'],
        ]);

        $approvalRequest = $this->service->create(
            $workspace_id,
            $request->attributes->get('user_id'),
            [
                'sourceType' => $data['sourceType'],
                'sourceId' => $data['sourceId'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'reviewerUserIds' => $data['reviewerUserIds'] ?? [],
            ],
            $request->header('Idempotency-Key')
        );

        return response()->json($approvalRequest->toApiArray(), 201);
    }

    public function index(Request $request, string $workspace_id): JsonResponse
    {
        $this->assertAction($request, 'approval:read');

        $result = $this->service->list($workspace_id);

        return response()->json([
            'data' => array_map(fn ($item) => $item->toApiArray(), $result->items()),
            'meta' => [
                'total' => $result->total(),
            ],
        ]);
    }

    public function show(Request $request, string $workspace_id, string $request_id): JsonResponse
    {
        $this->assertAction($request, 'approval:read');

        return response()->json($this->service->find($workspace_id, $request_id)->toApiArray());
    }

    public function approve(Request $request, string $workspace_id, string $request_id): JsonResponse
    {
        $this->assertAction($request, 'approval:decide');

        $data = $request->validate([
            'comment' => ['nullable', 'string'],
        ]);

        return response()->json($this->service->decide($workspace_id, $request_id, 'approve', $request->attributes->get('user_id'), $data)->toApiArray());
    }

    public function reject(Request $request, string $workspace_id, string $request_id): JsonResponse
    {
        $this->assertAction($request, 'approval:decide');

        $data = $request->validate([
            'reason' => ['nullable', 'string'],
        ]);

        return response()->json($this->service->decide($workspace_id, $request_id, 'reject', $request->attributes->get('user_id'), $data)->toApiArray());
    }

    public function cancel(Request $request, string $workspace_id, string $request_id): JsonResponse
    {
        $this->assertAction($request, 'approval:cancel');

        $data = $request->validate([
            'reason' => ['nullable', 'string'],
        ]);

        return response()->json($this->service->decide($workspace_id, $request_id, 'cancel', $request->attributes->get('user_id'), $data)->toApiArray());
    }

    private function assertAction(Request $request, string $action): void
    {
        $actions = $request->attributes->get('user_actions', []);
        if (!in_array($action, $actions, true)) {
            abort(403, 'Forbidden');
        }
    }
}
