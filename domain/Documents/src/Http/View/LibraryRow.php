<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use Domain\Documents\Data\PublicationCard;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document or report in the library: its card, and its project's label where the list names one.
 */
#[TypeScript]
final class LibraryRow extends Data
{
    public function __construct(
        public readonly PublicationCard $card,
        public readonly string|null $project,
    ) {}
}
