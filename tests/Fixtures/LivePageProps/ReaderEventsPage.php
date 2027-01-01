<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Inertia\LiveProp;

final class ReaderEventsPage extends PageObject
{
    public function __construct(
        #[DataResolver(NoteReader::class)]
        public readonly LiveProp|string $note,
    ) {}

    public function component(): string
    {
        return 'notes/ReaderEvents';
    }
}
