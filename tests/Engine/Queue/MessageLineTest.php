<?php

declare(strict_types=1);

namespace Tests\Engine\Queue;

use App\Drivers\Jobs\RemoveFilesOfPrunedProcess;
use App\Drivers\Jobs\RemoveFilesOfRetiredActor;
use App\Drivers\Jobs\SweepAgentContainers;
use App\Engine\Drivers\Accounts\Jobs\EraseAccountLogin;
use App\Engine\Drivers\Accounts\Jobs\PublishAccountLogin;
use App\Engine\Drivers\Accounts\Jobs\WatchAccountLogin;
use App\Engine\Extensions\Jobs\LookForDueVersion;
use App\Engine\Extensions\Jobs\RemoveExtensionLookupContainer;
use App\Engine\Files\Jobs\TemporaryFolderCleaner;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Publishing\Jobs\UpdateStartedAgent;
use App\Engine\Queue\Enums\WorkerLine;
use App\Engine\Sharing\Jobs\EraseShareSecret;
use App\Engine\Sharing\Jobs\SweepSharedCopies;
use App\Engine\Sharing\Jobs\SweepSharedLinks;
use ArrayObject;
use Domain\Artifacts\Jobs\EraseLinkSecret;
use Domain\Artifacts\Jobs\RemoveKeptArtifactFiles;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Jobs\ResumeInteractionSearches;
use Domain\Artifacts\Jobs\SweepArtifactFiles;
use Domain\Artifacts\Jobs\SweepArtifactFolders;
use Domain\Artifacts\Jobs\SweepArtifactLinks;
use Domain\Artifacts\Jobs\SweepHeldArtifactFiles;
use Domain\Automation\Jobs\PreviewCheck;
use Domain\Automation\Jobs\PruneAutomationHistories;
use Domain\Core\Agents\Jobs\DoneAgentRetirement;
use Domain\Core\Agents\Jobs\FinishedAgentFileCleanup;
use Domain\Core\Agents\Jobs\FinishedAgentStateCleanup;
use Domain\Core\Agents\Jobs\FreeAgentRetirement;
use Domain\Core\Agents\Jobs\LeftReadingCommandCleanup;
use Domain\Core\Agents\Jobs\RemoveFolderOfDeletedAccount;
use Domain\Core\Inboxes\Jobs\RemoveUnnamedUploads;
use Domain\Demos\Jobs\RemoveDemoContainers;
use Domain\Demos\Jobs\SettleDueDemos;
use Domain\Integrations\Jobs\DeleteOldIntegrationChange;
use Domain\Integrations\Jobs\EndAccountKey;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Jobs\FindServiceIcons;
use Domain\Integrations\Jobs\UpdateUseRequester;
use Domain\JournalLinks\Jobs\CheckPublicAddress;
use Domain\JournalLinks\Jobs\DropUnclaimedLinkFile;
use Domain\JournalLinks\Jobs\EndTunnelSignIn;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Jobs\QuietLinkSweeper;
use Domain\JournalLinks\Jobs\SweepLinkFiles;
use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Jobs\RunCopiedTool;
use Domain\Plugins\Jobs\UnusedSnapshotCleaner;
use Domain\Projects\Jobs\AbandonedWorktreeCleanup;
use Domain\Projects\Jobs\CheckProjectBundle;
use Domain\Projects\Jobs\EndedTransferCleanup;
use Domain\Projects\Jobs\ForgetBundleFiles;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Domain\Projects\Jobs\MeasureDockerDisk;
use Domain\Projects\Jobs\MeasureUnusedVolumes;
use Domain\Projects\Jobs\MoveProjectBranch;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Projects\Jobs\PlaceReturnedBundle;
use Domain\Projects\Jobs\ProjectBundleFilesCleanup;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Jobs\RemoveProjectDocker;
use Domain\Projects\Jobs\RemoveUnusedVolume;
use Domain\Projects\Jobs\StopIdleProjectDocker;
use Domain\Projects\Jobs\StopProjectDocker;
use Domain\Secrets\Jobs\EraseSecretValue;
use Domain\Toolkits\Jobs\ToolkitBuildRecovery;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Queue\Attributes;
use Illuminate\Queue\Attributes\ReadsQueueAttributes;
use Illuminate\Support\Facades\Queue;
use ReflectionClass;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * What takes long or may wait stays off the default queue, which delivers messages.
 */
#[WalkerTest]
final class MessageLineTest extends EngineTestCase
{
    use ReadsQueueAttributes;

    /**
     * The jobs that run every so many minutes.
     */
    private const array TIMED = [
        LookForDueVersion::class,
        TemporaryFolderCleaner::class,
        SweepSharedCopies::class,
        SweepSharedLinks::class,
        ResumeInteractionSearches::class,
        SweepArtifactFiles::class,
        SweepArtifactFolders::class,
        SweepArtifactLinks::class,
        SweepHeldArtifactFiles::class,
        PruneAutomationHistories::class,
        DoneAgentRetirement::class,
        FinishedAgentFileCleanup::class,
        FinishedAgentStateCleanup::class,
        LeftReadingCommandCleanup::class,
        RemoveFolderOfDeletedAccount::class,
        RemoveUnnamedUploads::class,
        SettleDueDemos::class,
        DeleteOldIntegrationChange::class,
        FindServiceIcons::class,
        UpdateUseRequester::class,
        QuietLinkSweeper::class,
        SweepLinkFiles::class,
        UnusedSnapshotCleaner::class,
        AbandonedWorktreeCleanup::class,
        EndedTransferCleanup::class,
        InspectInstallationStorage::class,
        ProjectBundleFilesCleanup::class,
        StopIdleProjectDocker::class,
        ToolkitBuildRecovery::class,
    ];

    /**
     * The jobs a change sends.
     */
    private const array SENT = [
        RemoveFilesOfPrunedProcess::class,
        RemoveFilesOfRetiredActor::class,
        SweepAgentContainers::class,
        EraseAccountLogin::class,
        RemoveExtensionLookupContainer::class,
        EraseShareSecret::class,
        EraseLinkSecret::class,
        RemoveReleaseFolder::class,
        RemoveKeptArtifactFiles::class,
        DropUnclaimedLinkFile::class,
        FreeAgentRetirement::class,
        RemoveDemoContainers::class,
        EndAccountKey::class,
        EraseAccountToken::class,
        CheckPublicAddress::class,
        EndTunnelSignIn::class,
        EraseLinkKey::class,
        DeleteCheckMemory::class,
        ForgetBundleFiles::class,
        MeasureDockerDisk::class,
        MeasureUnusedVolumes::class,
        RemakeableVolumeCleanup::class,
        RemoveProjectDocker::class,
        RemoveUnusedVolume::class,
        StopProjectDocker::class,
        EraseSecretValue::class,
    ];

    /**
     * The jobs somebody waits for, each with its own line.
     */
    private const array AWAITED = [
        RunCopiedTool::class => 'copies',
        CheckProjectBundle::class => 'copies',
        PackProjectBundle::class => 'copies',
        PlaceReturnedBundle::class => 'copies',
        MoveProjectBranch::class => 'copies',
        InstallAgentPublication::class => 'copies',
        UpdateStartedAgent::class => 'copies',
        WatchAccountLogin::class => 'signins',
        PublishAccountLogin::class => 'signins',
        PreviewCheck::class => 'checks',
    ];

    public function test_the_clock_sends_each_timed_job_to_the_long_line(): void
    {
        $asked = $this->askedConnections();
        $events = $this->app->make(Schedule::class)->events();

        foreach (self::TIMED as $job) {
            $asked->exchangeArray([]);
            $event = array_find($events, static fn (Event $event): bool => $event->description === $job);

            $event->run($this->app);

            $this->assertSame(['long'], $asked->getArrayCopy(), $job);
        }
    }

    public function test_each_job_a_change_sends_is_for_the_long_line(): void
    {
        foreach (self::SENT as $job) {
            $blank = new ReflectionClass($job)->newInstanceWithoutConstructor();

            $connection = $this->getAttributeValue($blank, Attributes\Connection::class, 'connection');

            $this->assertSame('long', $connection, $job);
        }
    }

    public function test_each_job_somebody_waits_for_has_a_line_of_its_own(): void
    {
        foreach (self::AWAITED as $job => $line) {
            $blank = new ReflectionClass($job)->newInstanceWithoutConstructor();

            $connection = $this->getAttributeValue($blank, Attributes\Connection::class, 'connection');

            $this->assertSame($line, $connection, $job);
        }
    }

    public function test_a_tool_an_agent_waits_for_goes_first_on_the_copy_workers(): void
    {
        $blank = new ReflectionClass(RunCopiedTool::class)->newInstanceWithoutConstructor();

        $queue = $this->getAttributeValue($blank, Attributes\Queue::class, 'queue');

        $this->assertSame(WorkerLine::AWAITED_QUEUE, $queue);
    }

    /**
     * The connections asked for a queue from now on.
     */
    private function askedConnections(): ArrayObject
    {
        $asked = new ArrayObject();
        $fake = Queue::fake();
        $factory = $this->mock(Factory::class);

        $factory->shouldReceive('connection')->andReturnUsing(static function (string|null $name) use ($asked, $fake) {
            $asked->append($name);

            return $fake;
        });

        return $asked;
    }
}
