<?php

declare(strict_types=1);

namespace BoxLabels;

use App\Engine\Domains\Contracts\Extension;
use Override;

/**
 * An extension whose root is its name alone, for tests that need one that loads.
 */
final class BoxLabelsExtension implements Extension
{
    #[Override]
    public function title(): string
    {
        return 'Box labels';
    }

    #[Override]
    public function domains(): array
    {
        return [];
    }
}
