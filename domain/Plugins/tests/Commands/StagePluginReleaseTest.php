<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StagePluginReleaseCommand::class)]
final class StagePluginReleaseTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_owner_stages_the_shipped_package_once_off_and_approves_that_exact_copy(): void
    {
        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $staged = $this->dispatch(new StagePluginReleaseCommand('code-commandments'));
        $again = $this->dispatch(new StagePluginReleaseCommand('code-commandments'));

        $plugin = Plugin::query()->where('key', 'code-commandments')->firstOrFail();

        $this->assertSame($staged->id, $again->id);
        $this->assertSame('1.0.0', $staged->version);
        $this->assertSame(1, $plugin->releases()->count());
        $this->assertSame(0, $plugin->projectPlugins()->where('state', ProjectPluginState::On)->count());

        $this->dispatch(new ApprovePluginReleaseCommand($plugin->id, $staged->id, $staged->digest));

        $this->assertNotNull($plugin->releases()->firstOrFail()->approved_at);
    }

    public function test_a_package_the_journal_does_not_ship_or_an_actor_who_is_no_owner_is_refused(): void
    {
        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $this->assertThrows(
            fn () => $this->dispatch(new StagePluginReleaseCommand('../code-commandments')),
            PluginRefused::class,
        );
        $this->assertThrows(fn () => $this->dispatch(new StagePluginReleaseCommand('absent')), PluginRefused::class);
        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->dispatch(
                new StagePluginReleaseCommand('code-commandments'),
            )),
            PluginRefused::class,
        );
        $this->assertSame(0, Plugin::query()->count());
    }
}
