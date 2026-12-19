<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Enums\ProjectLinkChoice;

/**
 * The user's choice about a project's link, and when the code of the link the page showed ends, so a press on an older
 * link changes nothing.
 */
final class UpdateProjectLinkData extends CommandData
{
    public function __construct(
        public readonly ProjectLinkChoice $choice,
        public readonly int $codeExpiresAt,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(ProjectLinkChoice $choice, int $codeExpiresAt): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
