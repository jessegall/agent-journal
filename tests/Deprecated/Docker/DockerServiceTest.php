<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * Starting and stopping a container: each test runs a small alpine container that sleeps until it is stopped.
 */
final class DockerServiceTest extends DockerTestCase
{
    private const string WROTE = 'wrote-through-the-mask';

    private const string IMAGE = 'alpine:3.20';

    private const array COMMAND = ['sleep', '300'];

    #[Test]
    public function it_starts_a_container_that_runs_its_command(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);

        $this->assertStringStartsWith('journal-docker-test-', $container->name);
        $this->assertTrue($this->inspect($container)['State']['Running']);
        $this->assertSame(self::COMMAND, $this->inspect($container)['Config']['Cmd']);
    }

    #[Test]
    public function it_stops_a_running_container(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);

        $this->docker()->stopContainer($container->id, 5);

        $this->assertFalse($this->inspect($container)['State']['Running']);
    }

    #[Test]
    public function stopping_a_stopped_container_leaves_it_stopped(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);
        $this->docker()->stopContainer($container->id, 5);

        $this->docker()->stopContainer($container->id, 5);

        $this->assertFalse($this->inspect($container)['State']['Running']);
    }

    #[Test]
    public function stopping_a_removed_container_passes_as_it_is_gone_already(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);
        $this->docker()->removeContainer($container->id);

        $this->docker()->stopContainer($container->id, 5);

        $this->assertSame(404, $this->engine()->get("/containers/{$container->id}/json")->status());
    }

    #[Test]
    public function removing_a_removed_container_passes_as_it_is_gone_already(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);
        $this->docker()->removeContainer($container->id);

        $this->docker()->removeContainer($container->id);

        $this->assertSame(404, $this->engine()->get("/containers/{$container->id}/json")->status());
    }

    #[Test]
    public function it_kills_a_running_container_at_once_and_a_stopped_or_removed_one_stays_so(): void
    {
        $running = $this->start(self::IMAGE, self::COMMAND);
        $removed = $this->start(self::IMAGE, self::COMMAND);
        $this->docker()->removeContainer($removed->id);

        $this->docker()->killContainer($running->id);
        $this->docker()->killContainer($running->id);
        $this->docker()->killContainer($removed->id);

        $this->assertFalse($this->inspect($running)['State']['Running']);
        $this->assertSame(404, $this->engine()->get("/containers/{$removed->id}/json")->status());
    }

    #[Test]
    public function a_stopped_container_gives_its_output_and_exit_code_and_a_running_one_gives_none(): void
    {
        $running = $this->start(self::IMAGE, self::COMMAND);
        $ended = $this->start(self::IMAGE, ['sh', '-c', 'printf journal-output; exit 3']);
        $this->exitCodeOf($ended);

        $this->assertNull($this->docker()->exitCodeOf($running->id));
        $this->assertSame(3, $this->docker()->exitCodeOf($ended->id));
        $this->assertStringContainsString('journal-output', $this->docker()->outputOf($ended->id));
    }

    #[Test]
    public function a_removed_container_is_gone_even_while_it_ran(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);

        $this->docker()->removeContainer($container->id);

        $this->assertSame(404, $this->engine()->get("/containers/{$container->id}/json")->status());
    }

    #[Test]
    public function a_container_is_found_by_its_name_and_a_missing_one_is_not(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);

        $this->assertSame($container->id, $this->docker()->inspectNamed($container->name)?->id);
        $this->assertNull($this->docker()->inspectNamed('journal-docker-test-missing'));
    }

    #[Test]
    public function a_started_container_reads_as_started_and_one_with_another_description_does_not(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);
        $name = 'journal-docker-test-other-'.Str::lower(Str::random(8));
        $body = ['Image' => self::IMAGE, 'Cmd' => self::COMMAND, 'Labels' => ['journal.start' => str_repeat('0', 64)]];
        $id = $this->engine()->post("/containers/create?name={$name}", $body)->throw()->json('Id');

        $asStarted = $this->docker()->inspectNamed($container->name)?->isAsStarted();
        $changed = $this->docker()->inspectNamed($name)?->isAsStarted();
        $this->docker()->removeContainer($id);

        $this->assertSame([true, false], [$asStarted, $changed]);
    }

    #[Test]
    public function a_container_made_but_never_started_reads_as_made_with_its_labels_and_starts_once_requested(): void
    {
        $name = 'journal-docker-test-made-'.Str::lower(Str::random(8));
        $body = ['Image' => self::IMAGE, 'Cmd' => self::COMMAND, 'Labels' => ['journal.turn' => 'turn-1']];
        $id = $this->engine()->post("/containers/create?name={$name}", $body)->throw()->json('Id');

        $made = $this->docker()->inspectNamed($name);
        $this->docker()->startCreated($id);
        $started = $this->docker()->inspectNamed($name);
        $this->docker()->removeContainer($id);

        $this->assertSame([true, true, false], [
            $made?->state->isCreatedOnly(),
            $made?->hasLabel('journal.turn', 'turn-1'),
            $made?->hasLabel('journal.turn', 'turn-2'),
        ]);
        $this->assertFalse($started?->state->isCreatedOnly());
    }

    #[Test]
    public function a_container_starts_in_its_working_folder_with_its_folder_masked_where_requested(): void
    {
        $volume = 'journal-test-mounts-'.Str::lower(Str::random(8));
        $this->engine()->post('/volumes/create', ['Name' => $volume])->throw();
        $container = $this->docker()->startContainer(new ContainerStart(
            self::IMAGE,
            'journal-docker-test-'.Str::lower(Str::random(8)),
            ['sh', '-c', 'pwd; ls -A .journal; touch .journal/x && echo '.self::WROTE],
            mounts: [new Mount($volume, '/work', false), Mount::mask('/work/.journal')],
            workingFolder: '/work',
        ));
        $this->started($container);

        $this->exitCodeOf($container);
        $output = $this->logsOf($container);
        $this->engine()->delete("/volumes/{$volume}?force=true");

        $this->assertStringContainsString('/work', $output);
        $this->assertStringNotContainsString(self::WROTE, $output);
    }
}
