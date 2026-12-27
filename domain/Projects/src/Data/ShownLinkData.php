<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Models\Project;

/**
 * The link a page showed when somebody pressed a button on it, by the time its code ends: a press on an older link
 * changes nothing.
 */
final class ShownLinkData extends CommandData
{
    public function __construct(public readonly int $codeExpiresAt) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int $codeExpiresAt): static
    {
        return self::validateAndCreate(['codeExpiresAt' => $codeExpiresAt]);
    }

    /**
     * The link the project has now.
     */
    public static function ofProject(Project $project): self
    {
        return self::new($project->linkCodeExpiresAt());
    }
}
