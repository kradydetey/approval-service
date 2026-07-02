<?php

namespace App\Services;

use App\Events\ApprovalRequestStateChanged;
use App\Models\ApprovalRequest;
use App\Models\ApprovalRequestEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ApprovalRequestService
{
    public function create(string $workspaceId, string $actorUserId, array $data, ?string $idempotencyKey = null): ApprovalRequest
    {
        $normalizedKey = $idempotencyKey ?: $this->buildFingerprint($workspaceId, $actorUserId, $data);

        $existing = ApprovalRequest::query()
            ->where('workspace_id', $workspaceId)
            ->where('idempotency_key', $normalizedKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($workspaceId, $actorUserId, $data, $normalizedKey): ApprovalRequest {
            $request = ApprovalRequest::create([
                'workspace_id' => $workspaceId,
                'source_type' => $data['sourceType'],
                'source_id' => $data['sourceId'],
                'title' => $data['title'],
                'description' => $data['description'],
                'reviewer_user_ids' => $data['reviewerUserIds'] ?? [],
                'status' => 'pending',
                'requested_by_user_id' => $actorUserId,
                'idempotency_key' => $normalizedKey,
            ]);

            $this->recordEvent($request, 'created', $actorUserId, [
                'source_type' => $request->source_type,
                'source_id' => $request->source_id,
                'reviewer_user_ids' => $request->reviewer_user_ids,
            ]);

            event(new ApprovalRequestStateChanged($request, 'created'));

            Log::info('Approval request created', [
                'request_id' => $request->id,
                'workspace_id' => $workspaceId,
                'actor_user_id' => $actorUserId,
                'source_type' => $request->source_type,
            ]);

            return $request;
        });
    }

    public function list(string $workspaceId)
    {
        return ApprovalRequest::query()
            ->where('workspace_id', $workspaceId)
            ->latest('created_at')
            ->paginate(20);
    }

    public function find(string $workspaceId, string $requestId): ApprovalRequest
    {
        return ApprovalRequest::query()
            ->where('workspace_id', $workspaceId)
            ->findOrFail($requestId);
    }

    public function decide(string $workspaceId, string $requestId, string $decision, string $actorUserId, array $payload): ApprovalRequest
    {
        return DB::transaction(function () use ($workspaceId, $requestId, $decision, $actorUserId, $payload): ApprovalRequest {
            $request = ApprovalRequest::query()
                ->where('workspace_id', $workspaceId)
                ->findOrFail($requestId);

            if (in_array($request->status, ['approved', 'rejected', 'canceled'], true)) {
                abort(409, 'Approval request already has a final decision.');
            }

            if ($decision === 'cancel' && !in_array($request->status, ['pending', 'rejected'], true)) {
                abort(409, 'Cancellation is only allowed before a final decision is made.');
            }

            $request->status = match ($decision) {
                'approve' => 'approved',
                'reject' => 'rejected',
                'cancel' => 'canceled',
                default => abort(400, 'Unsupported decision.'),
            };

            $request->decision = $request->status;
            $request->decision_made_by_user_id = $actorUserId;
            $request->decision_made_at = now();

            if ($decision === 'approve') {
                $request->decision_comment = $payload['comment'] ?? null;
            } elseif ($decision === 'reject') {
                $request->decision_reason = $payload['reason'] ?? null;
            } else {
                $request->decision_reason = $payload['reason'] ?? null;
            }

            $request->save();

            $eventPayload = $this->sanitizePayload($payload);
            $this->recordEvent($request, $decision, $actorUserId, $eventPayload);
            event(new ApprovalRequestStateChanged($request, $decision));

            return $request;
        });
    }

    private function recordEvent(ApprovalRequest $request, string $eventType, string $actorUserId, array $payload): void
    {
        ApprovalRequestEvent::create([
            'approval_request_id' => $request->id,
            'event_type' => $eventType,
            'actor_user_id' => $actorUserId,
            'workspace_id' => $request->workspace_id,
            'payload' => $this->sanitizePayload($payload),
        ]);
    }

    private function buildFingerprint(string $workspaceId, string $actorUserId, array $data): string
    {
        $payload = [
            'workspace_id' => $workspaceId,
            'actor_user_id' => $actorUserId,
            'source_type' => $data['sourceType'] ?? null,
            'source_id' => $data['sourceId'] ?? null,
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'reviewer_user_ids' => $data['reviewerUserIds'] ?? [],
        ];

        return 'req_' . substr(hash('sha256', json_encode($payload)), 0, 24);
    }

    private function sanitizePayload(array $payload): array
    {
        $sensitive = ['token', 'password', 'secret', 'authorization', 'api_key', 'access_token', 'refresh_token', 'email', 'storage_key', 'signed_url', 'provider_url', 'provider_payload'];

        $sanitize = function ($value) use (&$sanitize, $sensitive) {
            if (is_array($value)) {
                $sanitized = [];
                foreach ($value as $key => $item) {
                    $normalizedKey = strtolower((string) $key);
                    $sanitized[$key] = in_array($normalizedKey, $sensitive, true) ? '[REDACTED]' : $sanitize($item);
                }

                return $sanitized;
            }

            if (is_string($value)) {
                return str_contains(strtolower($value), 'http') ? '[REDACTED]' : $value;
            }

            return $value;
        };

        return $sanitize($payload);
    }
}
