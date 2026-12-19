<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Engine\Records\Events\LinkDeleted;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(DeleteLinkCommand::class)]
final class DeleteLinkTest extends EngineTestCase
{
    public function test_the_link_goes(): void
    {
        $authenticatedActorId = $this->actor()->actorId();
        $link = $this->dispatch(new CreateLinkCommand('task:01JAAAAAAAAAAAAAAAAAAAAAAA', 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB'));

        $this->recordEvents();

        $this->dispatch(new DeleteLinkCommand($link->id));

        $this->assertDatabaseCount('record_links', 0);
        $this->assertRaised(LinkDeleted::class);
    }
}
