<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\Tables\Chat;

use App\Domains\Domain;
use App\Support\NamespaceExports;

final class ChatDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain for the table rules.';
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
