<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use Domain\Plugins\Commands\ForgetProject\ForgetProjectCommand;
use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Jobs\UnusedSnapshotCleaner;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsFindings;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(UnusedSnapshotCleaner::class)]
final class UnusedSnapshotCleanerTest extends PluginPageTestCase
{
    use SeedsFindings;

    public function test_a_copy_no_check_names_goes_and_one_of_a_kept_or_a_running_check_stays(): void
    {
        $kept = $this->copyMade(hoursAgo: 5);
        $failed = $this->copyMade(hoursAgo: 5);
        $running = $this->copyMade(hoursAgo: 0);

        $this->checkRunOf($this->choiceWithRules(), ['state' => 'passed', 'snapshot_folder' => $kept]);

        $this->assertSame($failed, $this->removedOf($kept, $failed, $running));
    }

    public function test_the_copies_of_a_deleted_project_go(): void
    {
        $choice = $this->choiceWithRules();
        $copy = $this->copyMade(hoursAgo: 5);

        $this->checkRunOf($choice, ['state' => 'passed', 'snapshot_folder' => $copy]);

        $this->assertSame('', $this->removedOf($copy));

        Queue::fake([DeleteCheckMemory::class]);

        $this->dispatch(new ForgetProjectCommand($choice->projectId));

        $this->assertSame($copy, $this->removedOf($copy));
    }

    /**
     * The name of a copy that was made the hours ago.
     */
    private function copyMade(int $hoursAgo): string
    {
        return strtolower((string) Str::ulid(now()->subHours($hoursAgo)));
    }

    /**
     * What the job removes when the volume holds these copies.
     */
    private function removedOf(string ...$copies): string
    {
        $docker = new SeenDocker();
        $docker->output = implode("\n", $copies);

        $this->app->instance(DockerService::class, $docker);
        $this->app->call([new UnusedSnapshotCleaner(), 'handle']);

        $newest = $docker->startedContainers[count($docker->startedContainers) - 1];

        return $newest->environment->valueOf('REMOVE')->getOrElse('');
    }
}
