<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Settings\Enums\SettingsOutcome;
use Spatie\LaravelData\Data;

/**
 * The result of a settings command: the owner's revision after it, and whether it changed anything.
 *
 * @deprecated
 */
final class SettingsChange extends Data
{
    public function __construct(
        public readonly string $owner,
        public readonly int $revision,
        public readonly SettingsOutcome $outcome,
    ) {}

    public static function changeOf(SettingsRecord $record, SettingsOutcome $outcome): self
    {
        $recordResource = $record->asResource();

        return new self($recordResource->owner, $recordResource->revision, $outcome);
    }
}
