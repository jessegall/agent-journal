<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Extensions\Commands\FetchExtension\FetchExtensionCommand;
use App\Engine\Extensions\Commands\StopExtensionLookup\StopExtensionLookupCommand;
use App\Engine\Extensions\Data\FetchExtensionData;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Options\Some;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopExtensionLookupCommand::class)]
final class StopExtensionLookupCommandTest extends EngineTestCase
{
    private const string COMMIT = '0123456789012345678901234567890123456789';

    private SeenDocker $docker;

    /**
     * @var list<ShortLivedContainer>
     */
    private array $ran = [];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();
        $this->app->instance(DockerService::class, $this->docker);
    }

    public function test_a_look_stopped_before_it_starts_runs_no_container_and_keeps_nothing(): void
    {
        $this->containersAnswer();
        Queue::fake([FetchExtension::class]);
        $actorId = $this->look('press-1');

        $this->dispatch(new StopExtensionLookupCommand('press-1'));
        $this->runTheFetch();

        $this->assertSame([], $this->ran);
        $this->assertTrue($this->notes()->of($actorId)->isEmpty());
        $this->assertSame(0, ExtensionVersion::query()->count());
    }

    public function test_a_look_stopped_while_its_container_runs_keeps_nothing(): void
    {
        $this->containersAnswer(fn () => $this->dispatch(new StopExtensionLookupCommand('press-1')));
        Queue::fake([FetchExtension::class]);
        $actorId = $this->look('press-1');

        $this->runTheFetch();

        $container = $this->ran[0];

        $this->assertCount(1, $this->ran);
        $this->assertSame(ExtensionFetchNotes::containerNameOf($actorId, 'press-1'), $container->start->name);
        $this->assertFalse($container->goesOn->get()(''));
        $this->assertTrue($this->notes()->of($actorId)->isEmpty());
        $this->assertSame(0, ExtensionVersion::query()->count());
    }

    public function test_the_container_of_the_look_is_removed_by_its_name(): void
    {
        Queue::fake([FetchExtension::class]);
        $actorId = $this->look('press-1');
        $name = ExtensionFetchNotes::containerNameOf($actorId, 'press-1');
        $this->docker->keepExited($name, 0);
        $this->docker->keepExited('journal-plugin-git-stage-another', 0);

        $this->dispatch(new StopExtensionLookupCommand('press-1'));

        $this->assertSame([$name], $this->docker->removedContainers);
    }

    public function test_the_look_of_somebody_else_goes_on(): void
    {
        Queue::fake([FetchExtension::class]);
        $first = $this->look('press-1');

        $this->actor();
        $this->dispatch(new StopExtensionLookupCommand('press-1'));

        $this->assertTrue($this->notes()->of($first)->isDefined());
        $this->assertFalse($this->notes()->isStopped($first, new Some('press-1')));
    }

    public function test_stopping_an_older_look_leaves_the_newer_one_shown(): void
    {
        Queue::fake([FetchExtension::class]);
        $actorId = $this->look('press-1');
        $this->dispatch(new FetchExtensionCommand(new FetchExtensionData('acme/other', asked: new Some('press-2'))));

        $this->dispatch(new StopExtensionLookupCommand('press-1'));

        $this->assertSame('acme/other', $this->notes()->of($actorId)->get()->repository);
    }

    public function test_a_look_stopped_before_it_was_noted_is_never_shown(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new StopExtensionLookupCommand('press-1'));
        $this->notes()->looking($actorId, RepositoryLink::read('acme/box-labels')->get(), new Some('press-1'));

        $this->assertTrue($this->notes()->of($actorId)->isEmpty());
    }

    /**
     * Has a new user look at a link, and gives that user's id.
     */
    private function look(string $asked): string
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new FetchExtensionCommand(new FetchExtensionData('acme/box-labels', asked: new Some($asked))));

        return $actorId;
    }

    private function runTheFetch(): void
    {
        $job = Queue::pushed(FetchExtension::class)->sole();

        $this->app->make(Dispatcher::class)->dispatchSync($job);
    }

    private function notes(): ExtensionFetchNotes
    {
        return $this->app->make(ExtensionFetchNotes::class);
    }

    /**
     * Has every container answer with one release tag and a file, after the closure ran.
     */
    private function containersAnswer(\Closure|null $whileRunning = null): void
    {
        $tags = self::COMMIT."\trefs/tags/v1.2.0\nresult\ttags\n";
        $tree = "commit\t".self::COMMIT."\nfile\tcomposer.json\t".base64_encode('{}')."\nresult\tstaged\n";
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            function (ShortLivedContainer $container) use ($whileRunning, $tags, $tree): ContainerResult {
                $this->ran[] = $container;

                if ($whileRunning !== null) {
                    $whileRunning();
                }

                $isListing = $container->start->environment->has('LIST_TAGS');

                return new ContainerResult(new Some(0), $isListing ? $tags : $tree);
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }
}
