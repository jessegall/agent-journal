<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Data\Attributes\Trimmed;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The new label of a box; left out, the box keeps its own.
 */
final class LabelBoxData extends StickerData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(10)]
        public readonly string|Optional $label = new Optional(),
    ) {}
}
