<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Http\Attributes\ResolvedBy;
use App\Http\LiveEventList;
use App\Http\Pages\PageObject;
use Inertia\LiveProp;

/**
 * The right way: a property typed LiveProp whose resolver names its events.
 */
final class NamedEventsPage extends PageObject
{
    public function __construct(
        #[ResolvedBy(NoteResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
        public readonly LiveProp|string $note,
    ) {}

    public function component(): string
    {
        return 'notes/NamedEvents';
    }
}
