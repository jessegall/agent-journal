<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Leaky;

use App\Actors\Contracts\Actor;
use App\Domains\Domain;
use App\Support\NamespaceExports;

final class LeakyDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that exports a class it does not own.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->contracts(Actor::class)
            ->build();
    }
}
