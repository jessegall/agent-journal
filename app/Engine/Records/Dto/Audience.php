<?php

declare(strict_types=1);

namespace App\Engine\Records\Dto;

use App\Engine\Records\Enums\AudienceType;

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
}
