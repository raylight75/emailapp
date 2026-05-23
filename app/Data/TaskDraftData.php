<?php

namespace App\Data;

readonly class TaskDraftData
{
    /**
     * @param  list<string>  $missingInformation
     */
    public function __construct(
        public string $type,
        public string $title,
        public string $summary,
        public string $priority,
        public ?string $suggestedProject,
        public ?string $suggestedTeam,
        public float $confidence,
        public array $missingInformation,
        public ?string $suggestedNextAction,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'title' => $this->title,
            'summary' => $this->summary,
            'priority' => $this->priority,
            'suggested_project' => $this->suggestedProject,
            'suggested_team' => $this->suggestedTeam,
            'confidence' => $this->confidence,
            'missing_information' => $this->missingInformation,
            'suggested_next_action' => $this->suggestedNextAction,
        ];
    }
}
