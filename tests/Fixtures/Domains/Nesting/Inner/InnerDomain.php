<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Nesting\Inner;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class InnerDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain inside the folder and namespace of another domain.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
