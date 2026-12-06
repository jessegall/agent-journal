<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ThreeCycle\Chat;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\ThreeCycle\Hooks\HooksDomain;

final class ChatDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain in a cycle of three.';
    }

    public function requires(): array
    {
        return [HooksDomain::class];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
