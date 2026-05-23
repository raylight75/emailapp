<?php

namespace Tests\Feature;

use App\Models\TaskDraft;
use Tests\TestCase;

class TaskDraftApprovalTest extends TestCase
{
    private function createDraft(): TaskDraft
    {
        $response = $this->postJson('/api/incoming-emails', [
            'from' => 'pm@company.com',
            'subject' => 'Feature request for reporting dashboard',
            'body' => 'Please add a feature to export monthly reports from the dashboard for the billing project.',
        ]);

        $response->assertCreated();

        return TaskDraft::query()->findOrFail($response->json('id'));
    }

    public function test_approve_flow(): void
    {
        $draft = $this->createDraft();

        $response = $this->postJson("/api/task-drafts/{$draft->id}/approve");

        $response->assertOk()
            ->assertJsonPath('status', 'approved');

        $this->assertNotNull($response->json('approved_at'));

        $this->assertDatabaseHas('approval_decisions', [
            'task_draft_id' => $draft->id,
            'action' => 'approved',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'task_draft.approved']);
    }

    public function test_reject_flow(): void
    {
        $draft = $this->createDraft();

        $response = $this->postJson("/api/task-drafts/{$draft->id}/reject", [
            'reason' => 'Not actionable for engineering.',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'rejected');

        $this->assertDatabaseHas('approval_decisions', [
            'task_draft_id' => $draft->id,
            'action' => 'rejected',
        ]);
    }

    public function test_override_flow(): void
    {
        $draft = $this->createDraft();

        $response = $this->postJson("/api/task-drafts/{$draft->id}/override", [
            'reason' => 'Operator corrected priority and title.',
            'fields' => [
                'title' => '[FEATURE] Custom reporting export',
                'priority' => 'low',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'overridden')
            ->assertJsonPath('draft.title', '[FEATURE] Custom reporting export')
            ->assertJsonPath('draft.priority', 'low');

        $this->assertDatabaseHas('approval_decisions', [
            'task_draft_id' => $draft->id,
            'action' => 'overridden',
        ]);
    }

    public function test_prevent_double_approval(): void
    {
        $draft = $this->createDraft();

        $this->postJson("/api/task-drafts/{$draft->id}/approve")->assertOk();
        $response = $this->postJson("/api/task-drafts/{$draft->id}/approve");

        $response->assertStatus(409)
            ->assertJsonPath('error', 'invalid_approval_state');
    }

    public function test_cannot_reject_approved_draft(): void
    {
        $draft = $this->createDraft();

        $this->postJson("/api/task-drafts/{$draft->id}/approve")->assertOk();
        $response = $this->postJson("/api/task-drafts/{$draft->id}/reject");

        $response->assertStatus(409);
    }

    public function test_cannot_override_approved_draft(): void
    {
        $draft = $this->createDraft();

        $this->postJson("/api/task-drafts/{$draft->id}/approve")->assertOk();
        $response = $this->postJson("/api/task-drafts/{$draft->id}/override", [
            'reason' => 'Too late',
            'fields' => ['priority' => 'low'],
        ]);

        $response->assertStatus(409);
    }

    public function test_override_without_reason_is_rejected(): void
    {
        $draft = $this->createDraft();

        $response = $this->postJson("/api/task-drafts/{$draft->id}/override", [
            'fields' => ['priority' => 'low'],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_show_returns_email_evaluation_and_audit_logs(): void
    {
        $draft = $this->createDraft();

        $response = $this->getJson("/api/task-drafts/{$draft->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'incoming_email',
                'ai_evaluation',
                'approval_decisions',
                'audit_logs',
            ]);

        $this->assertNotEmpty($response->json('audit_logs'));
    }

    public function test_overridden_draft_can_be_approved(): void
    {
        $draft = $this->createDraft();

        $this->postJson("/api/task-drafts/{$draft->id}/override", [
            'reason' => 'Adjusted fields',
            'fields' => ['priority' => 'high'],
        ])->assertOk();

        $response = $this->postJson("/api/task-drafts/{$draft->id}/approve");

        $response->assertOk()->assertJsonPath('status', 'approved');
    }
}
