<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\CommandData;
use App\Engine\Records\Attributes\RecordReferenceText;

/**
 * The record a draft moves to.
 */
final class MoveAutomationDraftData extends CommandData
{
    public function __construct(
        #[RecordReferenceText]
        public readonly string $place,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $place): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
