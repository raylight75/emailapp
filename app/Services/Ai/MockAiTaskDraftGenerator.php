<?php

namespace App\Services\Ai;

use App\Contracts\TaskDraftGeneratorInterface;
use App\Data\IncomingEmailData;
use App\Data\TaskDraftData;
use App\Exceptions\AiProviderException;
use App\Exceptions\EmailTooVagueException;
use App\Exceptions\MissingAiFieldsException;

class MockAiTaskDraftGenerator implements TaskDraftGeneratorInterface
{
    private const string PROVIDER = 'mock';

    public function generateFromEmail(IncomingEmailData $email): TaskDraftData
    {
        if (str_contains(strtolower($email->subject), '[ai-fail]')) {
            throw new AiProviderException('Mock AI provider is temporarily unavailable.');
        }

        $combined = strtolower($email->subject.' '.$email->body);

        if ($this->isTooVague($combined)) {
            throw new EmailTooVagueException(
                'Email content is too vague to produce a reliable task draft. Please provide more context.'
            );
        }

        $type = $this->detectType($combined);
        $priority = $this->detectPriority($combined);
        $confidence = $this->calculateConfidence($combined, $type, $priority);
        $missing = $this->detectMissingInformation($combined);

        $draft = new TaskDraftData(
            type: $type,
            title: $this->buildTitle($email->subject, $type),
            summary: $this->buildSummary($email->body),
            priority: $priority,
            suggestedProject: $this->detectProject($combined),
            suggestedTeam: $this->detectTeam($combined),
            confidence: $confidence,
            missingInformation: $missing,
            suggestedNextAction: $this->suggestNextAction($type, $missing),
        );

        $this->assertMandatoryFields($draft);

        return $draft;
    }

    public function providerName(): string
    {
        return self::PROVIDER;
    }

    private function isTooVague(string $combined): bool
    {
        $actionableKeywords = ['bug', 'issue', 'error', 'feature', 'request', 'help', 'urgent', 'deploy', 'fix'];
        $hasKeyword = false;

        foreach ($actionableKeywords as $keyword) {
            if (str_contains($combined, $keyword)) {
                $hasKeyword = true;
                break;
            }
        }

        return ! $hasKeyword && str_word_count($combined) < 12;
    }

    private function detectType(string $combined): string
    {
        if (preg_match('/\b(bug|error|broken|crash|fix)\b/', $combined)) {
            return 'bug';
        }

        if (preg_match('/\b(feature|enhancement|improvement|add)\b/', $combined)) {
            return 'feature';
        }

        if (preg_match('/\b(question|how|what|clarify)\b/', $combined)) {
            return 'question';
        }

        return 'task';
    }

    private function detectPriority(string $combined): string
    {
        if (preg_match('/\b(urgent|asap|critical|p0|blocker)\b/', $combined)) {
            return 'high';
        }

        if (preg_match('/\b(low priority|whenever|nice to have)\b/', $combined)) {
            return 'low';
        }

        return 'medium';
    }

    private function calculateConfidence(string $combined, string $type, string $priority): float
    {
        $score = 0.45;

        if ($type !== 'task') {
            $score += 0.15;
        }

        if ($priority === 'high') {
            $score += 0.1;
        }

        if (str_contains($combined, 'project')) {
            $score += 0.1;
        }

        if (str_word_count($combined) > 25) {
            $score += 0.1;
        }

        return min(round($score, 4), 0.99);
    }

    /**
     * @return list<string>
     */
    private function detectMissingInformation(string $combined): array
    {
        $missing = [];

        if (! preg_match('/\b(project|repo|repository)\b/', $combined)) {
            $missing[] = 'target_project';
        }

        if (! preg_match('/\b(deadline|due|by\s+\w+day|eta)\b/', $combined)) {
            $missing[] = 'deadline';
        }

        if (! preg_match('/\b(steps|reproduce|expected|actual)\b/', $combined) && str_contains($combined, 'bug')) {
            $missing[] = 'reproduction_steps';
        }

        return $missing;
    }

    private function detectProject(string $combined): ?string
    {
        if (preg_match('/\bproject[:\s]+([a-z0-9\-_]+)/i', $combined, $matches)) {
            return $matches[1];
        }

        if (str_contains($combined, 'billing')) {
            return 'billing-platform';
        }

        if (str_contains($combined, 'mobile')) {
            return 'mobile-app';
        }

        return null;
    }

    private function detectTeam(string $combined): ?string
    {
        if (str_contains($combined, 'security')) {
            return 'security';
        }

        if (str_contains($combined, 'infra') || str_contains($combined, 'deploy')) {
            return 'platform';
        }

        if (str_contains($combined, 'support')) {
            return 'customer-success';
        }

        return 'engineering';
    }

    private function buildTitle(string $subject, string $type): string
    {
        $cleanSubject = trim($subject);

        return sprintf('[%s] %s', strtoupper($type), $cleanSubject);
    }

    private function buildSummary(string $body): string
    {
        $normalized = preg_replace('/\s+/', ' ', trim($body)) ?? '';

        return mb_substr($normalized, 0, 500);
    }

    /**
     * @param  list<string>  $missing
     */
    private function suggestNextAction(string $type, array $missing): string
    {
        if ($missing !== []) {
            return 'Request clarifications from the sender before creating a final task.';
        }

        return match ($type) {
            'bug' => 'Triage with engineering and assign to the on-call engineer.',
            'feature' => 'Review with product and estimate scope.',
            'question' => 'Route to the appropriate subject-matter expert.',
            default => 'Review draft and approve or override before task creation.',
        };
    }

    private function assertMandatoryFields(TaskDraftData $draft): void
    {
        $values = $draft->toArray();
        $missing = [];

        foreach (['type', 'title', 'summary', 'priority'] as $field) {
            $value = $values[$field] ?? null;

            if ($value === null || $value === '') {
                $missing[] = $field;
            }
        }

        if ($missing !== []) {
            throw new MissingAiFieldsException($missing);
        }
    }
}
