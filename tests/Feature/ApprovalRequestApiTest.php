<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalRequestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_and_retrieve_an_approval_request(): void
    {
        $response = $this->withHeaders($this->authHeaders('ws_1', 'usr_1', ['approval:create', 'approval:read']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests', [
                'sourceType' => 'publication',
                'sourceId' => 'pub_123',
                'title' => 'Instagram reel draft',
                'description' => 'Needs final approval',
                'reviewerUserIds' => ['usr_1', 'usr_2'],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('workspace_id', 'ws_1');

        $requestId = $response->json('id');

        $this->withHeaders($this->authHeaders('ws_1', 'usr_1', ['approval:read']))
            ->getJson('/api/v1/workspaces/ws_1/approval-requests/' . $requestId)
            ->assertStatus(200)
            ->assertJsonPath('id', $requestId);
    }

    public function test_requests_are_scoped_to_workspace_and_duplicates_are_idempotent(): void
    {
        $payload = [
            'sourceType' => 'publication',
            'sourceId' => 'pub_999',
            'title' => 'Duplicate request',
            'description' => 'Needs approval',
            'reviewerUserIds' => ['usr_1'],
        ];

        $first = $this->withHeaders($this->authHeaders('ws_1', 'usr_1', ['approval:create', 'approval:read']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests', $payload);

        $first->assertStatus(201);
        $requestId = $first->json('id');

        $second = $this->withHeaders($this->authHeaders('ws_1', 'usr_1', ['approval:create', 'approval:read']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests', $payload);

        $second->assertStatus(201)
            ->assertJsonPath('id', $requestId);

        $this->withHeaders($this->authHeaders('ws_2', 'usr_1', ['approval:read']))
            ->getJson('/api/v1/workspaces/ws_2/approval-requests')
            ->assertStatus(200)
            ->assertExactJson(['data' => [], 'meta' => ['total' => 0]]);
    }

    public function test_approval_rejection_and_cancellation_follow_final_state_rules(): void
    {
        $create = $this->withHeaders($this->authHeaders('ws_1', 'usr_1', ['approval:create', 'approval:read']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests', [
                'sourceType' => 'scenario',
                'sourceId' => 'scn_1',
                'title' => 'Scenario review',
                'description' => 'Needs signoff',
                'reviewerUserIds' => ['usr_2'],
            ]);

        $requestId = $create->json('id');

        $this->withHeaders($this->authHeaders('ws_1', 'usr_2', ['approval:decide']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests/' . $requestId . '/approve', [
                'comment' => 'Approved',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'approved');

        $this->withHeaders($this->authHeaders('ws_1', 'usr_2', ['approval:decide']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests/' . $requestId . '/reject', [
                'reason' => 'Brand tone is wrong',
            ])
            ->assertStatus(409);

        $this->withHeaders($this->authHeaders('ws_1', 'usr_2', ['approval:cancel']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests/' . $requestId . '/cancel', [
                'reason' => 'Draft was removed',
            ])
            ->assertStatus(409);
    }

    public function test_reject_and_cancel_transitions_work(): void
    {
        $create = $this->withHeaders($this->authHeaders('ws_1', 'usr_1', ['approval:create', 'approval:read']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests', [
                'sourceType' => 'edit',
                'sourceId' => 'edit_2',
                'title' => 'Edit review',
                'description' => 'Needs decision',
                'reviewerUserIds' => ['usr_3'],
            ]);

        $requestId = $create->json('id');

        $this->withHeaders($this->authHeaders('ws_1', 'usr_3', ['approval:decide']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests/' . $requestId . '/reject', [
                'reason' => 'Wrong format',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'rejected');

        $this->withHeaders($this->authHeaders('ws_1', 'usr_3', ['approval:cancel']))
            ->postJson('/api/v1/workspaces/ws_1/approval-requests/' . $requestId . '/cancel', [
                'reason' => 'Canceled after review',
            ])
            ->assertStatus(409);
    }

    private function authHeaders(string $workspaceId, string $userId, array $actions): array
    {
        return [
            'X-Workspace-Id' => $workspaceId,
            'X-User-Id' => $userId,
            'X-User-Actions' => implode(',', $actions),
        ];
    }
}
