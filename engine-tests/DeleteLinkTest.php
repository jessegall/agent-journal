<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Engine\Records\Events\LinkDeleted;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(DeleteLinkCommand::class)]
final class DeleteLinkTest extends EngineTestCase
{
    public function test_the_link_goes(): void
    {
        $authenticatedActorId = $this->actor()->getKey();
        $link = $this->dispatch(new CreateLinkCommand($authenticatedActorId, 'task:01JAAAAAAAAAAAAAAAAAAAAAAA', 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB'));
        $this->recordEvents();

        $this->dispatch(new DeleteLinkCommand($link->id));

        $this->assertDatabaseCount('record_links', 0);
        $this->assertRaised(LinkDeleted::class);
    }
}
