<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types;

use App\Web\Attributes\Resolver;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

final class ResolvedLabelData extends Data
{
    public function __construct(
        #[Resolver(VisitLabelResolver::class)]
        #[MapInputName('visit_label')]
        public readonly string $label,
        public readonly int $position,
    ) {}
}
