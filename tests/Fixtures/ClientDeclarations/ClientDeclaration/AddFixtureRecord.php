<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

final class AddFixtureRecord
{
    public function __invoke(): string
    {
        return 'added';
    }
}
