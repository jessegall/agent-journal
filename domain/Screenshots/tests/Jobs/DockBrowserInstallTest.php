<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Tests\Support\SeedsAgentLines;
use Domain\Screenshots\Commands\RequestBrowser\RequestBrowserCommand;
use Domain\Screenshots\Jobs\DockBrowserInstall;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\Policies\BrowserInstallPolicy;
use Domain\Screenshots\Resources\BrowserInstallResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockBrowserInstall::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class DockBrowserInstallTest extends EngineTestCase
{
    use SeedsAgentLines;

    public function test_an_agent_far_down_asks_the_user_for_the_browser_in_the_chat_of_the_user(): void
    {
        [$chatId, $agent] = $this->agentTwoDownFromAChat();

        $install = $this->asActor($agent, $this->requestBrowser(...));

        $this->assertSame(
            [RecordReference::to(BrowserInstall::class, $install->id)->toText()],
            DockItem::query()->openIn($chatId)->pluck('record')->all(),
        );

        $asked = BrowserInstall::findById($install->id)->get();
        $user = $this->current()->actor();

        $this->assertTrue($this->app->make(BrowserInstallPolicy::class)->update($user, $asked));
    }

    /**
     * The browser asked for in the chat the acting agent works in.
     */
    private function requestBrowser(): BrowserInstallResource
    {
        $inboxId = $this->app->make(CurrentInbox::class)->id()->get();

        return $this->dispatch(new RequestBrowserCommand($inboxId));
    }
}
