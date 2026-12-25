<?php

declare(strict_types=1);

namespace App\Engine\Records\Dto;

use App\Engine\Records\Enums\AudienceType;
use App\Engine\Records\RecordReference;

/**
 * Those a record is shared with: one actor, or everybody who works in a project.
 */
final readonly class Audience
{
    private function __construct(public AudienceType $type, public string $id) {}

    /**
     * The one actor.
     */
    public static function ofActor(string $actorId): self
    {
        return new self(AudienceType::Actor, $actorId);
    }

    /**
     * Everybody who works in the project.
     */
    public static function ofProject(string $projectId): self
    {
        return new self(AudienceType::Project, $projectId);
    }

    /**
     * The audience of a text such as project:01J....
     */
    public static function fromText(string $text): self
    {
        $reference = RecordReference::fromText($text);

        return AudienceType::from($reference->type)->audienceOf($reference->id);
    }

    /**
     * The audience as a text such as project:01J....
     */
    public function toText(): string
    {
        return new RecordReference($this->type->value, $this->id)->toText();
    }

    /**
     * Whether it is everybody who works in a project.
     */
    public function isProject(): bool
    {
        return $this->type->is(AudienceType::Project);
    }
}
