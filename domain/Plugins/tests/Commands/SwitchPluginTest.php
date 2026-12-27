<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Events\PluginReleaseRevoked;
use Domain\Plugins\Events\ProjectPluginSwitched;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[CommandTest(SwitchPluginOnCommand::class)]
#[CommandTest(SwitchPluginOffCommand::class)]
#[CommandTest(RevokePluginReleaseCommand::class)]
final class SwitchPluginTest extends EngineTestCase
{
    private const string DIGEST = 'sha256:reviewed';

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string CHECKOUT = '01JCHECKOUTAAAAAAAAAAAAAAA';

    public function test_an_owner_switches_an_approved_release_on_and_off_for_one_project_each_a_new_revision(): void
    {
        [$pluginId, $releaseId] = $this->approvedRelease();

        $this->dispatch(new SwitchPluginOnCommand($pluginId, $releaseId, self::PROJECT, 0, new Some(self::CHECKOUT)));

        $choice = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();

        $this->assertSame(ProjectPluginState::On, $choice->state);
        $this->assertSame(1, $choice->grant_revision);

        $this->assertThrows(
            fn () => $this->dispatch(new SwitchPluginOffCommand($pluginId, self::PROJECT, 0)),
            PluginRefused::class,
        );

        $this->dispatch(new SwitchPluginOffCommand($pluginId, self::PROJECT, 1));

        $off = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();

        $this->assertSame(ProjectPluginState::Off, $off->state);
        $this->assertSame(2, $off->grant_revision);
    }

    public function test_a_revoked_release_is_off_for_its_project_at_once_and_cannot_be_switched_on_or_approved(): void
    {
        [$pluginId, $releaseId] = $this->approvedRelease();

        $this->recordEvents();

        $this->dispatch(new SwitchPluginOnCommand($pluginId, $releaseId, self::PROJECT, 0, new Some(self::CHECKOUT)));
        $this->dispatch(new RevokePluginReleaseCommand($pluginId, $releaseId));

        $this->assertRaised(ProjectPluginSwitched::class, self::hasRevision(1));
        $this->assertRaised(ProjectPluginSwitched::class, self::hasRevision(2));
        $this->assertRaised(PluginReleaseRevoked::class);

        $choice = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();

        $this->assertSame(ProjectPluginState::Off, $choice->state);
        $this->assertSame(2, $choice->grant_revision);

        $this->assertThrows(
            fn () => $this->dispatch(new SwitchPluginOffCommand($pluginId, self::PROJECT, 1)),
            PluginRefused::class,
        );

        $this->assertThrows(
            fn () => $this->dispatch(
                new SwitchPluginOnCommand($pluginId, $releaseId, self::PROJECT, 2, new Some(self::CHECKOUT)),
            ),
            PluginRefused::class,
        );

        $this->assertThrows(
            fn () => $this->dispatch(new ApprovePluginReleaseCommand($pluginId, $releaseId, self::DIGEST)),
            PluginRefused::class,
        );
    }

    #[WritesRecords('a release that lost its approval, which no command takes back')]
    public function test_a_checkout_of_another_project_or_a_release_not_approved_is_refused(): void
    {
        [$pluginId, $releaseId] = $this->approvedRelease();
        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturn(new Collection());

        $this->app->instance(ProjectsApi::class, $projects);

        $this->assertThrows(
            fn () => $this->dispatch(
                new SwitchPluginOnCommand($pluginId, $releaseId, self::PROJECT, 0, new Some('elsewhere')),
            ),
            PluginRefused::class,
        );

        DB::table('plugin_releases')->where('id', $releaseId)->update(['approved_at' => null]);

        $found = $this->createStub(ProjectsApi::class);

        $found->method('findMany')->willReturn(new Collection([$this->createStub(ProjectContract::class)]));
        $found->method('exists')->willReturn(true);

        $this->app->instance(ProjectsApi::class, $found);

        $this->assertThrows(
            fn () => $this->dispatch(
                new SwitchPluginOnCommand($pluginId, $releaseId, self::PROJECT, 0, new Some(self::CHECKOUT)),
            ),
            PluginRefused::class,
        );

        $this->assertSame(0, Plugin::query()->findOrFail($pluginId)->projectPlugins()->count());
    }

    public function test_the_folder_a_project_is_linked_to_needs_no_checkout_and_no_link_is_refused(): void
    {
        [$pluginId, $releaseId] = $this->approvedRelease();
        $command = new SwitchPluginOnCommand($pluginId, $releaseId, self::PROJECT, 0);

        $this->useProjectLinkedTo(new None());
        $this->assertThrows(fn () => $this->dispatch($command), PluginRefused::class);

        $this->useProjectLinkedTo(new Some('/Users/someone/journal'));
        $this->dispatch($command);

        $choice = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();

        $this->assertSame(ProjectPluginState::On, $choice->state);
        $this->assertTrue($choice->checkout_id->isEmpty());
    }

    /**
     * Has every project found be linked to the folder.
     *
     * @param  Option<string>  $folder
     */
    private function useProjectLinkedTo(Option $folder): void
    {
        $project = $this->createStub(ProjectContract::class);

        $project->method('linkedFolder')->willReturn($folder);

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturn(new Collection([$project]));
        $projects->method('exists')->willReturn(true);

        $this->app->instance(ProjectsApi::class, $projects);
    }

    /**
     * A plugin with one release an owner approved, acting as that owner, in a journal whose project has one checkout.
     *
     * @return array{string, string}
     */
    #[WritesRecords('a release that was staged before, which takes a repository to fetch')]
    private function approvedRelease(): array
    {
        $owner = $this->actingOwner();

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturn(new Collection([$this->createStub(ProjectContract::class)]));
        $projects->method('exists')->willReturn(true);

        $this->app->instance(ProjectsApi::class, $projects);

        $pluginId = (string) Str::ulid();
        $releaseId = (string) Str::ulid();
        $now = now();

        DB::table('plugins')->insert([
            'id' => $pluginId,
            'actor_id' => $owner->actorId(),
            'key' => 'code-commandments',
            'source' => 'built-in',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('plugin_releases')->insert([
            'id' => $releaseId,
            'plugin_id' => $pluginId,
            'version' => '1.0.0',
            'manifest_version' => 1,
            'protocol_version' => 1,
            'digest' => self::DIGEST,
            'manifest' => '{}',
            'capabilities' => '[]',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->dispatch(new ApprovePluginReleaseCommand($pluginId, $releaseId, self::DIGEST));

        return [$pluginId, $releaseId];
    }

    /**
     * Whether a switch made the grant revision given.
     *
     * @param  int  $revision
     * @return Closure(ProjectPluginSwitched): bool
     */
    private static function hasRevision(int $revision): Closure
    {
        return static fn (ProjectPluginSwitched $switched): bool => $switched->grantRevision === $revision;
    }
}
