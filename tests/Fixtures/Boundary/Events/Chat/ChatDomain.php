<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\Events\Chat;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class ChatDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that raises MessageSent.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
