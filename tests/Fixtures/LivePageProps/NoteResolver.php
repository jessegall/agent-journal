<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Deprecated\Http\Pages\PageDataResolver;


/**
 * @extends PageDataResolver<string>
 */
final class NoteResolver extends PageDataResolver
{
    protected function resolveValue(): string
    {
        return 'A note';
    }
}
