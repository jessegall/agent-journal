<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\NoteNewestVersion\NoteNewestVersionCommand;
use App\Engine\Extensions\Console\ExtensionUpdater;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Extensions\Jobs\RequestExtensionInstall;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Updates\Contracts\UpdateFolder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ExtensionUpdater::class)]
final class ExtensionUpdaterTest extends EngineTestCase
{
    use LooksAtInstalledExtensions;
    use WritesUpdaterReports;

    private const string NEWEST = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_the_newest_version_is_installed_in_the_name_of_an_owner(): void
    {
        $extension = $this->installedWithNewer();
        $newer = $this->keptVersion('box-labels', digest: 'second');

        $this->answerWhileWaiting($newer, "result=updated\n");

        $this->artisan('extensions:update', ['package' => $extension->package])->assertSuccessful();

        $approved = ExtensionVersion::query()->findOrFail($newer->id);

        $this->assertSame($extension->added_by_actor_id, $approved->approved_by_actor_id);
    }

    public function test_the_restart_is_said_before_the_install_begins(): void
    {
        $extension = $this->installedWithNewer();
        $newer = $this->keptVersion('box-labels', digest: 'second');

        $this->answerWhileWaiting($newer, "result=updated\n");

        $this->artisan('extensions:update', ['package' => $extension->package])
            ->expectsOutputToContain(__('core.engine.extensions.console.extension_updater.restarting'))
            ->assertSuccessful();
    }

    public function test_a_second_run_during_an_install_says_it_is_still_installing_and_starts_nothing(): void
    {
        $extension = $this->installedWithNewer();
        $newer = $this->keptVersion('box-labels', digest: 'second');
        $this->writeReport('taken-extension-request', 'install '.Str::lower($newer->id).' '.time());
        Queue::fake([FetchExtension::class, RequestExtensionInstall::class]);

        $this->artisan('extensions:update', ['package' => $extension->package])
            ->expectsOutputToContain(__('core.engine.extensions.console.extension_updater.still_installing', [
                'name' => $extension->package,
            ]))
            ->assertSuccessful();

        Queue::assertNotPushed(FetchExtension::class);
        Queue::assertNotPushed(RequestExtensionInstall::class);
    }

    public function test_an_install_that_fails_ends_the_command_with_the_reason(): void
    {
        $extension = $this->installedWithNewer();
        $newer = $this->keptVersion('box-labels', digest: 'second');

        $this->answerWhileWaiting($newer, "result=failed\nreason=page\ndetail=/tickets\n");

        $this->artisan('extensions:update', ['package' => $extension->package])
            ->expectsOutputToContain('/tickets')
            ->assertFailed();
    }

    public function test_a_version_that_is_not_compatible_is_never_asked_for(): void
    {
        $extension = $this->installedWithNewer();
        $refusal = ['type' => 'changes_colors', 'about' => null];
        $newer = $this->keptVersion('box-labels', refusals: [$refusal], digest: 'second');

        $this->answerWhileWaiting($newer, "result=updated\n");

        $this->artisan('extensions:update', ['package' => $extension->package])->assertFailed();

        $this->assertTrue($this->app->make(UpdateFolder::class)->requestedExtensionVersion()->isEmpty());
    }

    public function test_the_newest_one_already_installed_stays_as_it_is(): void
    {
        [$extension] = $this->installed(['box-labels']);
        $this->reportFolder();
        $this->repositoryStandsAt(str_repeat('a', 40));
        Queue::fake([FetchExtension::class]);

        $this->artisan('extensions:update', ['package' => $extension->package])->assertSuccessful();

        Queue::assertNotPushed(FetchExtension::class);
    }

    public function test_a_repository_that_does_not_answer_ends_the_command(): void
    {
        [$extension] = $this->installed(['box-labels']);
        $this->reportFolder();
        $this->repositoryStandsAt('');

        $this->artisan('extensions:update', ['package' => $extension->package])->assertFailed();
    }

    public function test_an_extension_that_is_not_installed_is_never_installed_by_it(): void
    {
        $this->actingOwner();
        $this->reportFolder();
        $this->keptVersion('box-labels');
        Queue::fake([FetchExtension::class]);

        $this->artisan('extensions:update', ['package' => 'acme/box-labels'])->assertFailed();

        Queue::assertNotPushed(FetchExtension::class);
    }

    /**
     * An installed extension whose repository has a newer commit.
     */
    private function installedWithNewer(): Extension
    {
        [$extension] = $this->installed(['box-labels']);

        $this->reportFolder();
        $this->repositoryStandsAt(self::NEWEST);
        $this->dispatch(new NoteNewestVersionCommand($extension->id, self::NEWEST, 'bbbbbbb'));

        Queue::fake([FetchExtension::class]);

        return $extension;
    }

    /**
     * Ends the fetch with this version at the first wait, and the install with this result at the next.
     */
    private function answerWhileWaiting(ExtensionVersionResource $version, string $result): void
    {
        Sleep::fake();
        Sleep::whenFakingSleep(function () use ($version, $result): void {
            if ($this->app->make(UpdateFolder::class)->requestedExtensionVersion()->isDefined()) {
                $id = Str::lower($version->id);
                $now = time();

                $this->writeReport(
                    'status',
                    "change=install\nid={$id}\nrunning=no\nstarted={$now}\nfinished={$now}\n{$result}",
                );

                return;
            }

            $job = Queue::pushed(FetchExtension::class)->sole();
            $link = RepositoryLink::read($job->link)->get();

            $this->app->make(ExtensionFetchNotes::class)->found($job->actorId, $link, $version->id, $job->asked);
        });
    }
}
