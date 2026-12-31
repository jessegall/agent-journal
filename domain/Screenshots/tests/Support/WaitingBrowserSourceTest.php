<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Screenshots\Commands\FinishBrowserInstall\FinishBrowserInstallCommand;
use Domain\Screenshots\Commands\RequestBrowser\RequestBrowserCommand;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\Support\WaitingBrowserSource;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingBrowserSource::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class WaitingBrowserSourceTest extends EngineTestCase
{
    use ReadsWaitingRecords;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_browser_waits_for_the_user_of_its_asker_and_starts_the_asker_once_it_is_there(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Chat', [$user, $agent])->id;

        $install = $this->asActor($agent, fn () => $this->dispatch(new RequestBrowserCommand($inboxId)));

        [$waiting] = $this->waitingFor($user, BrowserInstall::class);

        $this->assertSame(route('chats.show', $inboxId), $waiting->address);
        $this->assertOnlyItsAskerFinds($user, BrowserInstall::class);

        $this->dispatch(new FinishBrowserInstallCommand($install->id, false));

        $this->assertCount(1, $this->waitingFor($user, BrowserInstall::class));

        $this->dispatch(new FinishBrowserInstallCommand($install->id, true));

        $this->assertSame([], $this->waitingFor($user, BrowserInstall::class));

        Queue::assertPushed(StartWithNotice::class, 1);
    }
}
