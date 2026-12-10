<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The log line opened by a search link, or a marker that the line is gone.
 *
 * @deprecated
 */
#[TypeScript]
final class SelectedTaskLogData extends Data
{
    public function __construct(public readonly TaskStreamEntryData|null $entry = null) {}
}
