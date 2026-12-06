<?php

declare(strict_types=1);

namespace Tests\Fixtures\Declarations\Deep\Inner;

use App\Domains\Domain;
use App\Support\NamespaceExports;

final class InnerDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain one level too deep.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
