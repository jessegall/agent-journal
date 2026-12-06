<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Http\Pages\Resolver;

/**
 * @extends Resolver<string>
 */
final class NoteResolver extends Resolver
{
    protected function resolveValue(): string
    {
        return 'A note';
    }
}
