<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExtensionRequirements\Cargo;

use App\Engine\Domains\Contracts\Extension;
use Override;

final class CargoExtension implements Extension
{
    #[Override]
    public function title(): string
    {
        return 'Cargo';
    }

    #[Override]
    public function domains(): array
    {
        return [];
    }
}
