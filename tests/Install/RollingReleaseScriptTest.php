<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Support\HeldServiceList;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * What a rolling update can start a second copy of, held against the services of the journal.
 */
#[TestSubject('scripts/lib/rolling-release.sh')]
final class RollingReleaseScriptTest extends EngineTestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function oldContainers(): iterable
    {
        $states = [
            'an old one that says unhealthy' => ['running unhealthy'],
            'an old one that has stopped' => ['exited none'],
            'an old one that keeps restarting' => ['restarting unhealthy'],
            'two left over from an update that broke off' => ['running healthy', 'running unhealthy'],
        ];

        foreach (['service', 'app', 'development'] as $road) {
            foreach ($states as $name => $old) {
                yield "{$road}: {$name}" => [$road, $old];
            }
        }
    }

    /**
     * @param  list<string>  $old
     */
    #[DataProvider('oldContainers')]
    public function test_an_update_waits_for_the_new_containers_alone(string $road, array $old): void
    {
        // The development road starts from the one app it noted when it began.
        if ($road === 'development' && count($old) > 1) {
            $old = ['running unhealthy'];
        }

        [$run, $containers] = $this->roll($road, $old, 'healthy');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertNotEmpty(preg_grep('/^new-/', array_keys($containers)));

        if ($road === 'service') {
            $this->assertEmpty(preg_grep('/^old-/', array_keys($containers)));
        }
    }

    #[TestWith(['service'])]
    #[TestWith(['app'])]
    #[TestWith(['development'])]
    public function test_a_new_container_that_does_not_get_healthy_stops_the_update_and_the_old_one_stays(
        string $road,
    ): void {
        [$run, $containers] = $this->roll($road, ['running healthy'], 'unhealthy');

        $this->assertFalse($run->hasSucceeded());
        $this->assertArrayHasKey('old-1', $containers);
    }

    public function test_what_only_a_held_request_can_replace_is_as_the_version_sent_out_had_it(): void
    {
        $sent = HeldServiceList::fromText(File::get(base_path(HeldServiceList::PATH)));
        $now = HeldServiceList::digestsOf(
            File::get(base_path('compose.yaml')),
            static fn (string $path): string => File::get(base_path($path)),
        );

        $this->assertSame([], $sent->faultsOf($now), sprintf(
            'An update to this holds every page. Undo the change, or add "holds: <reason>" to its line in %s.',
            HeldServiceList::PATH,
        ));
    }

    public function test_a_held_service_may_differ_only_with_a_reason_and_the_order_of_its_keys_is_no_change(): void
    {
        $compose = File::get(base_path('tests/Fixtures/RefactorTools/HeldServiceLister/compose.yaml'));
        $read = static fn (): string => "held\n";
        $sent = HeldServiceList::textOf(HeldServiceList::digestsOf($compose, $read));
        $reordered = str_replace("        volumes: [b, a]\n        image: docker", "        image: docker\n        volumes: [b, a]", $compose);
        $mounted = str_replace('volumes: [b, a]', 'volumes: [b, a, c]', $compose);
        $changed = HeldServiceList::digestsOf($mounted, $read);
        $excused = preg_replace('~ agent-docker$~m', ' agent-docker holds: a new mount', $sent);

        $this->assertSame([], HeldServiceList::fromText($sent)->faultsOf(HeldServiceList::digestsOf($reordered, $read)));
        $this->assertSame(['agent-docker'], HeldServiceList::fromText($sent)->faultsOf($changed));
        $this->assertSame([], HeldServiceList::fromText($excused)->faultsOf($changed));
    }

    public function test_the_guard_compares_what_the_script_compares(): void
    {
        $compared = array_map(
            static fn (string $line): string => Str::after($line, 'compared '),
            explode("\n", trim($this->printHeld(''))),
        );

        $this->assertEqualsCanonicalizing([...HeldServiceList::FILES, ...HeldServiceList::SERVICES], $compared);
    }

    #[TestWith(['agent-docker', 'update.held_service service agent-docker'])]
    #[TestWith(['.docker/agent/subuid', 'update.held_file file .docker/agent/subuid'])]
    public function test_an_update_that_cannot_roll_says_which_service_or_file_holds_it(
        string $changed,
        string $said,
    ): void {
        $this->assertStringEndsWith("compared {$changed}\n{$said}\n", $this->printHeld($changed));
    }

    public function test_every_service_rolls_or_is_listed_with_the_reason_it_cannot(): void
    {
        $docker = RecordedDocker::missing();

        $run = $docker->run(base_path('tests/Fixtures/Development/print-rollout.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
        ]);

        $docker->stop();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        [$rolled, $listed] = explode("\n-\n", trim($run->output));

        $rolled = explode(' ', $rolled);
        $reasons = [];

        foreach (explode("\n", $listed) as $line) {
            [$service, $reason] = explode(' ', $line, 2) + [1 => ''];

            $reasons[$service] = $reason;
        }

        $this->assertNotContains('', $reasons);
        $this->assertSame([], array_intersect($rolled, array_keys($reasons)));

        $services = array_keys(Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS)['services']);

        $this->assertSame([], array_values(array_diff($services, $rolled, array_keys($reasons))));
    }

    /**
     * The version that is installed asks the running front door for the last word of each line, so a folder there would
     * make the door anew at every look.
     */
    public function test_the_image_of_the_front_door_names_each_page_by_its_file(): void
    {
        $lines = explode("\n", File::get(base_path('.docker/web/Dockerfile')));
        $copies = array_filter($lines, static fn (string $line): bool => Str::is('COPY * /srv/*', $line));

        $this->assertNotEmpty($copies);

        foreach ($copies as $copy) {
            [, $file, $target] = explode(' ', $copy);

            $this->assertCount(3, explode(' ', $copy), $copy);
            $this->assertSame(basename($file), basename($target), $copy);
            $this->assertStringEndsNotWith('/', $target, $copy);
        }
    }

    public function test_services_a_release_no_longer_has_stop_together_and_go(): void
    {
        $calls = $this->removeGoneServices("app\nimages\ncopies\nlong", "app\nlong\njobs");

        $this->assertSame('compose ps -a -q images copies', $calls[0]);
        $this->assertSame('stop first second', $calls[1]);
        $this->assertContains('rm --volumes first', $calls);
        $this->assertContains('rm --volumes second', $calls);
    }

    #[TestWith(["app\nlong", "app\nlong\njobs"], 'nothing is gone')]
    #[TestWith(['', "app\nlong"], 'the services before are unknown')]
    #[TestWith(["app\nlong", ''], 'the services now are unknown')]
    public function test_no_service_goes_without_a_release_that_left_it_out(string $before, string $now): void
    {
        $this->assertSame([], $this->removeGoneServices($before, $now));
    }

    public function test_a_service_without_a_container_leaves_nothing_to_stop(): void
    {
        $calls = $this->removeGoneServices("app\nimages", 'app', hasContainers: false);

        $this->assertSame(['compose ps -a -q images'], $calls);
    }

    public function test_a_retired_dispatcher_goes_once_its_turns_ended_and_stays_while_they_run(): void
    {
        $docker = RecordedDocker::missing();
        $docker->addExecutable('docker', File::get(base_path('tests/Fixtures/Development/containers-docker.sh')));

        File::ensureDirectoryExists("{$docker->home}/containers");
        File::put("{$docker->home}/containers/busy", "running healthy\n");
        File::put("{$docker->home}/containers/ended", "exited none\n");
        File::put("{$docker->home}/retired", "busy\nended\ngone\n");

        $run = $docker->run(base_path('tests/Fixtures/Development/remove-drained-turns.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertSame("busy\n", File::get("{$docker->home}/retired"));
        $this->assertFileExists("{$docker->home}/containers/busy");
        $this->assertFileDoesNotExist("{$docker->home}/containers/ended");

        $docker->stop();
    }

    public function test_an_unchanged_minute_of_a_new_container_starting_starts_no_more_programs_than_this(): void
    {
        $most = ['date' => 20, 'docker' => 20, 'sleep' => 20];

        [$run, $docker] = $this->waitForHealth(600, 'echo "running healthy" > "$HOME/containers/two"');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $counts = $docker->programsOfTheMinute();

        foreach ($counts as $program => $count) {
            $this->assertLessThanOrEqual($most[$program] ?? 0, $count, "{$program}: ".json_encode($counts));
        }

        $docker->stop();
    }

    #[TestWith([600, 'echo "exited none" > "$HOME/containers/two"'], 'a container that ends')]
    #[TestWith([30, ''], 'a container that never gets healthy within its time')]
    public function test_the_wait_for_a_new_container_ends(int $seconds, string $afterTheMinute): void
    {
        [$run, $docker] = $this->waitForHealth($seconds, $afterTheMinute);

        $this->assertFalse($run->hasSucceeded());
        $docker->stop();
    }

    /**
     * Takes one road of an update against a service with these old containers and gives the containers it leaves.
     *
     * @param  list<string>  $old
     * @return array{ShellRun, array<string, string>}
     */
    private function roll(string $road, array $old, string $health): array
    {
        $docker = RecordedDocker::missing();
        $docker->addExecutable('docker', File::get(base_path('tests/Fixtures/Development/containers-docker.sh')));

        File::ensureDirectoryExists("{$docker->home}/containers");

        foreach ($old as $number => $state) {
            File::put("{$docker->home}/containers/old-".($number + 1), "{$state}\n");
        }

        $run = $docker->run(base_path('tests/Fixtures/Development/roll-beside.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'ROAD' => $road,
            'NEW_HEALTH' => $health,
        ]);

        $containers = [];

        foreach (File::files("{$docker->home}/containers") as $file) {
            $containers[$file->getFilename()] = trim($file->getContents());
        }

        $docker->stop();

        return [$run, $containers];
    }

    /**
     * Waits for two containers of which one still starts, and does what is given after a minute.
     *
     * @return array{ShellRun, RecordedDocker}
     */
    private function waitForHealth(int $seconds, string $afterTheMinute): array
    {
        $docker = RecordedDocker::missing();
        $docker->addExecutable('docker', File::get(base_path('tests/Fixtures/Development/containers-docker.sh')));

        File::ensureDirectoryExists("{$docker->home}/containers");
        File::put("{$docker->home}/containers/one", "running healthy\n");
        File::put("{$docker->home}/containers/two", "running starting\n");
        File::put("{$docker->home}/wait.sh", ". '".base_path('scripts/lib/rolling-release.sh')."'\n"
            ."wait_until_healthy {$seconds} one two\n");

        $docker->countPrograms("{$afterTheMinute}\n");

        return [$docker->run("{$docker->home}/wait.sh"), $docker];
    }

    /**
     * What Docker is told for a release with these services, after one with those before.
     *
     * @param  string  $before
     * @param  string  $now
     * @param  bool  $hasContainers
     * @return list<string>
     */
    private function removeGoneServices(string $before, string $now, bool $hasContainers = true): array
    {
        $run = Process::env([
            'JOURNAL_TEST_SOURCE' => base_path(),
            'JOURNAL_BEFORE' => $before,
            'JOURNAL_NOW' => $now,
            'NO_CONTAINERS' => $hasContainers ? 'no' : 'yes',
        ])->run(['sh', base_path('tests/Fixtures/Development/remove-gone-services.sh')]);

        $this->assertTrue($run->successful(), $run->errorOutput());

        return array_values(array_filter(explode("\n", $run->errorOutput())));
    }

    /**
     * What the look at the held services prints when the service or file of the name changed.
     */
    private function printHeld(string $changed): string
    {
        $docker = RecordedDocker::missing();

        $run = $docker->run(base_path('tests/Fixtures/Development/print-held.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'JOURNAL_TEST_CHANGED' => $changed,
        ]);

        $docker->stop();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        return $run->output;
    }
}
