<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\States;

use App\Engine\States\WakeLine;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Screenshots\Events\BrowserInstalled;
use Domain\Screenshots\States\ScreenshotsRootState;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScreenshotsRootState::class)]
final class ScreenshotsRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_agent_that_asked_starts_again_once_the_browser_is_there_and_no_other(): void
    {
        $asker = $this->agentActor()->actorId();
        $installed = new BrowserInstalled('install', 'inbox', $asker);

        $this->assertEquals(
            [new WakeLine('browser_install:install', __('screenshots.prompts.browser_installed'))],
            $this->linesFor($asker, $installed),
        );

        $this->assertSame([], $this->linesFor('someone-else', $installed));
    }

    /**
     * What the state of the actor gives when the browser is there.
     *
     * @param  string  $actorId
     * @param  BrowserInstalled  $event
     * @return list<WakeLine>
     */
    private function linesFor(string $actorId, BrowserInstalled $event): array
    {
        $state = $this->app->make(ScreenshotsRootState::class);

        $state->actorId = $actorId;

        return iterator_to_array($state->onBrowserInstalled($event), false);
    }
}
