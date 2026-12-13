<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\SelfRequiring;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class SelfRequiringDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires itself.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [self::class],
        );
    }
}
