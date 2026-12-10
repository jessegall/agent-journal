<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Deprecated\Support\Resolver\AbstractResolver;

/**
 * Reads the fixture record a record menu opens on.
 *
 * @extends AbstractResolver<MenuRecordFixture>
 */
final class MenuRecordResolver extends AbstractResolver
{
    protected function resolveValue(): MenuRecordFixture
    {
        return new MenuRecordFixture('record-1');
    }
}
