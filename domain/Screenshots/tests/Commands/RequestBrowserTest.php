<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Screenshots\Commands\RequestBrowser\RequestBrowserCommand;
use Domain\Screenshots\Enums\BrowserState;
use Domain\Screenshots\Events\BrowserInstallChanged;
use Domain\Screenshots\Models\BrowserInstall;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(RequestBrowserCommand::class)]
final class RequestBrowserTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_chat_asks_once_however_often_it_is_asked(): void
    {
        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Chat', $agent)->id;

        $this->journal->dispatched([new RequestBrowserCommand($inboxId)], function (AssertableJournal $journal): void {
            $journal->assertRaised(BrowserInstallChanged::class, times: 1);
        });

        $this->journal->dispatched([new RequestBrowserCommand($inboxId)], function (AssertableJournal $journal): void {
            $journal->assertRaised(BrowserInstallChanged::class, times: 0);
        });

        $this->assertSame([BrowserState::Asked], BrowserInstall::query()->pluck('state')->all());
    }
}
