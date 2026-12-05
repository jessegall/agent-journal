<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use Inertia\LiveProp;

final class UnnamedEventsPage extends PageObject
{
    public function __construct(
        #[Resolver(NoteResolver::class)]
        public readonly LiveProp|string $note,
    ) {}

    public function component(): string
    {
        return 'notes/UnnamedEvents';
    }
}
