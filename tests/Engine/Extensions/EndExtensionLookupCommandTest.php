<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\EndExtensionLookup\EndExtensionLookupCommand;
use App\Http\Live\RecordsChanged;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndExtensionLookupCommand::class)]
final class EndExtensionLookupCommandTest extends EngineTestCase
{
    public function test_the_end_of_a_look_reaches_the_open_pages(): void
    {
        $actor = $this->actor();

        Event::fake([RecordsChanged::class]);

        $this->dispatch(new EndExtensionLookupCommand($actor->actorId()));

        Event::assertDispatched(RecordsChanged::class);
    }
}
