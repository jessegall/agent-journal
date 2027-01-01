<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Http\Pages\Contracts\PageReader;
use Override;

/**
 * @implements PageReader<string>
 */
final class NoteReader implements PageReader
{
    #[Override]
    public function read(): string
    {
        return 'A note';
    }

    #[Override]
    public function reloadSignals(): array
    {
        return [];
    }
}
