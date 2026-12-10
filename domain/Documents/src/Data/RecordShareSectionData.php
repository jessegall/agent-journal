<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The props of a record's share part: the reference users share it by, such as report 12.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordShareSectionData extends Data
{
    public function __construct(public readonly string $reference) {}
}
