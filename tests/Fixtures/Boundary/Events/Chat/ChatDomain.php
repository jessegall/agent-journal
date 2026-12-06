<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\Events\Chat;

use App\Domains\Domain;
use App\Support\NamespaceExports;

final class ChatDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that raises MessageSent.';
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
