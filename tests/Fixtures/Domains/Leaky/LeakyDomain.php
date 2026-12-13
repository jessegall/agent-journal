<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Leaky;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class LeakyDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that exports a class it does not own.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
