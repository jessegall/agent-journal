<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\ModelConvention;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class ModelConventionDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain for the model conventions.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
