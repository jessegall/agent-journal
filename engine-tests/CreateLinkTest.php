<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Events\LinkCreated;
use App\Engine\Records\Exceptions\LinkRefused;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(CreateLinkCommand::class)]
final class CreateLinkTest extends EngineTestCase
{
    public function test_two_records_are_linked_once_either_way(): void
    {
        $authenticatedActorId = $this->actor()->getKey();
        $this->recordEvents();

        $link = $this->dispatch(new CreateLinkCommand($authenticatedActorId, 'task:01JAAAAAAAAAAAAAAAAAAAAAAA', 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB'));
        $again = new CreateLinkCommand($authenticatedActorId, 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB', 'task:01JAAAAAAAAAAAAAAAAAAAAAAA');

        $this->assertSame('task:01JAAAAAAAAAAAAAAAAAAAAAAA', $link->source);
        $this->assertRaised(LinkCreated::class);
        $this->assertThrows(fn () => $this->dispatch($again), LinkRefused::class);
    }

    public function test_a_record_is_not_linked_to_itself(): void
    {
        $command = new CreateLinkCommand($this->actor()->getKey(), 'task:01JAAAAAAAAAAAAAAAAAAAAAAA', 'task:01JAAAAAAAAAAAAAAAAAAAAAAA');

        $this->assertThrows(fn () => $this->dispatch($command), LinkRefused::class);
        $this->assertDatabaseCount('record_links', 0);
    }
}
