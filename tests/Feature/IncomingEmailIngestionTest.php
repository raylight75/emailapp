<?php

namespace Tests\Feature;

use App\Contracts\TaskDraftGeneratorInterface;
use App\Exceptions\AiProviderException;
use Tests\TestCase;

class IncomingEmailIngestionTest extends TestCase
{
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'from' => 'operator@company.com',
            'subject' => 'Critical bug in billing checkout',
            'body' => 'Users report a critical bug when applying coupons during checkout. Please investigate urgently.',
        ], $overrides);
    }

    public function test_successful_email_ingestion_creates_pending_task_draft(): void
    {
        $response = $this->postJson('/api/incoming-emails', $this->validPayload());

        $response->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('draft.type', 'bug')
            ->assertJsonPath('draft.priority', 'high')
            ->assertJsonStructure([
                'id',
                'draft' => [
                    'title',
                    'summary',
                    'confidence',
                    'suggested_next_action',
                ],
                'incoming_email' => ['from', 'subject', 'body'],
                'ai_evaluation' => ['provider', 'status', 'parsed_output'],
            ]);

        $this->assertDatabaseCount('incoming_emails', 1);
        $this->assertDatabaseCount('task_drafts', 1);
        $this->assertDatabaseCount('ai_evaluations', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'task_draft.created']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $payload = $this->validPayload();

        $this->postJson('/api/incoming-emails', $payload)->assertCreated();
        $response = $this->postJson('/api/incoming-emails', $payload);

        $response->assertStatus(409)
            ->assertJsonPath('error', 'duplicate_email');

        $this->assertDatabaseCount('incoming_emails', 1);
        $this->assertDatabaseCount('task_drafts', 1);
    }

    public function test_ai_failure_is_handled_and_persisted(): void
    {
        $response = $this->postJson('/api/incoming-emails', $this->validPayload([
            'subject' => '[ai-fail] Provider outage',
        ]));

        $response->assertStatus(502)
            ->assertJsonPath('error', 'ai_provider_failure');

        $this->assertDatabaseCount('task_drafts', 0);
        $this->assertDatabaseHas('incoming_emails', ['status' => 'failed']);
        $this->assertDatabaseHas('ai_evaluations', ['status' => 'failed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ai.evaluation.failed']);
    }

    public function test_ai_provider_exception_from_bound_service_is_handled(): void
    {
        $this->mock(TaskDraftGeneratorInterface::class, function ($mock): void {
            $mock->shouldReceive('generateFromEmail')
                ->once()
                ->andThrow(new AiProviderException('Upstream model timeout.'));
        });

        $response = $this->postJson('/api/incoming-emails', $this->validPayload([
            'subject' => 'Different subject for mock test',
        ]));

        $response->assertStatus(502);
        $this->assertDatabaseCount('task_drafts', 0);
    }

    public function test_vague_email_is_rejected(): void
    {
        $response = $this->postJson('/api/incoming-emails', [
            'from' => 'vague@example.com',
            'subject' => 'Quick note',
            'body' => 'Just checking in about some stuff later maybe.',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error', 'email_too_vague');

        $this->assertDatabaseCount('task_drafts', 0);
        $this->assertDatabaseHas('incoming_emails', ['status' => 'failed']);
    }

    public function test_incoming_email_validation_errors(): void
    {
        $response = $this->postJson('/api/incoming-emails', [
            'from' => 'not-an-email',
            'subject' => '',
            'body' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['from', 'subject', 'body']);
    }
}
