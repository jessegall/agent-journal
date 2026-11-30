<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The brief from the excerpt a search found on, or that the excerpt is gone because the brief changed since.
 */
#[TypeScript]
final class TaskBriefExcerpt extends Data
{
    public function __construct(
        public readonly string $text,
        public readonly bool $isGone,
    ) {}
}
