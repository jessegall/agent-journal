<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Pages\Contracts\PageReader;
use Domain\Core\Inboxes\Events\InboxEvent;
use Override;

/**
 * Gives a word for a page.
 *
 * @implements PageReader<string>
 */
final class WordReader implements PageReader
{
    #[Override]
    public function read(): string
    {
        return 'reader word';
    }

    #[Override]
    public function reloadSignals(): array
    {
        return [InboxEvent::class, ['broadcastName' => '.custom.event']];
    }
}
