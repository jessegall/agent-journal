<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Nesting;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class NestingDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain another one sits inside.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
