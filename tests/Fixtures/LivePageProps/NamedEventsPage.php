<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use App\Http\Pages\PageObject;
use Inertia\LiveProp;

/**
 * The right way: a property typed LiveProp whose resolver names its events.
 */
final class NamedEventsPage extends PageObject
{
    public function __construct(
        #[DataResolver(NoteResolver::class, invalidatedBy: [PageData::Documents])]
        public readonly LiveProp|string $note,
    ) {}

    public function component(): string
    {
        return 'notes/NamedEvents';
    }
}
