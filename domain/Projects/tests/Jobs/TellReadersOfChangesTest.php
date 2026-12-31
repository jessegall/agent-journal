<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Jobs\TellReadersOfChanges;
use Domain\Projects\Support\ListedPlaces;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Which reader is notified of changed files: one that runs, for a place that was searched, and nothing is started for it.
 */
#[TestSubject(TellReadersOfChanges::class)]
final class TellReadersOfChangesTest extends EngineTestCase
{
    use SeedsStorage;

    /**
     * What was asked over a socket.
     *
     * @var list<array<string, mixed>>
     */
    private array $questions = [];

    public function test_the_reader_of_a_searched_place_hears_which_files_changed(): void
    {
        $project = $this->agentInProject();

        Http::fake(function (Request $request) {
            $this->questions[] = $request->data();

            return Http::response('"noted"');
        });

        $this->tell();

        $this->assertSame([], $this->questions);

        $this->app->make(ListedPlaces::class)->note(FilesPlace::ofProject($project));
        $this->tell();

        $this->assertSame([['ask' => 'changed', 'paths' => ['a.ts'], 'is_lost' => false]], $this->questions);
    }

    public function test_nothing_is_started_for_a_reader_that_does_not_run(): void
    {
        $project = $this->agentInProject();
        $docker = $this->agentsDocker();

        $attempts = 0;

        Http::fake(static function () use (&$attempts): never {
            $attempts++;

            throw new ConnectionException('Nobody listens.');
        });

        $this->app->make(ListedPlaces::class)->note(FilesPlace::ofProject($project));
        $this->tell();

        $this->assertSame([], $docker->startedContainers);
        $this->assertSame(1, $attempts);
    }

    private function tell(): void
    {
        Queue::connection('sync')->push(new TellReadersOfChanges('agent-1', ['a.ts']));
    }

    /**
     * A project with its files in Docker, in which the agent works.
     */
    private function agentInProject(): string
    {
        $this->actor();

        $project = $this->readyProject()->id;

        $this->mock(WorkingProjectReader::class)->shouldReceive('projectOf')->andReturn(new Some($project));

        return $project;
    }
}
