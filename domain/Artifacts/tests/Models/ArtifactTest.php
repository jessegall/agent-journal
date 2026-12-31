<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use App\Engine\Pruning\RecordPruner;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\GoneRecordCleaner;
use App\Engine\Records\RecordReference;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(Artifact::class)]
final class ArtifactTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_the_agent_of_a_second_user_finds_nothing_by_number_id_list_or_count(): void
    {
        $this->actor();

        $artifact = $this->artifactOf($this->agentActor());
        $this->actor();

        $secondAgent = $this->agentActor();
        $records = $this->app->make(RecordTypeRegistry::class);
        $reference = RecordReference::to(Artifact::class, $artifact->id);
        $never = RecordReference::to(Artifact::class, '01aaaaaaaaaaaaaaaaaaaaaaaa');

        foreach ([$secondAgent] as $viewer) {
            $shown = $records->queryShownTo(Artifact::class, $viewer);

            $this->assertSame([], (clone $shown)->pluck('id')->all());
            $this->assertSame(0, (clone $shown)->count());
            $this->assertSame([], (clone $shown)->withNumber($artifact->number)->pluck('id')->all());
            $this->assertSame([], (clone $shown)->whereKey($artifact->id)->pluck('id')->all());
            $this->assertCount(1, $records->hiddenFrom($viewer, [$reference]));

            $this->asActor($viewer, function () use ($records, $reference, $never): void {
                $this->assertTrue($records->findShownRecord($reference)->isEmpty());
                $this->assertTrue($records->findShownRecord($never)->isEmpty());
            });
        }
    }

    public function test_its_menu_opens_its_page_of_its_own(): void
    {
        $this->actor();

        $artifact = Artifact::query()->findOrFail($this->artifactOf($this->agentActor())->id);
        $page = $artifact->recordActions()->actions[0];

        $this->assertTrue($page->opensOwnPage);
        $this->assertSame(route('artifacts.show', $artifact->id), $page->href->get());
    }

    public function test_its_user_still_reads_it_once_its_agent_is_gone(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $artifact = $this->artifactOf($agent);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new(isForced: true)));

        $this->assertSame([$artifact->id], $this->idsVisibleTo($user));
    }

    public function test_a_list_asks_the_database_the_same_whether_it_holds_one_or_twelve(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->artifactOf($agent);

        $one = $this->questionsOf(fn () => $this->idsVisibleTo($agent));

        foreach (range(2, 12) as $number) {
            $this->artifactOf($agent, "Screens {$number}");
        }

        $twelve = $this->questionsOf(fn () => $this->assertCount(12, $this->idsVisibleTo($agent)));

        $this->assertSame(count($one), count($twelve));
        $this->assertCount(1, array_filter($twelve, str_contains(?, '"artifacts"')));
    }

    public function test_with_the_domain_off_no_table_of_it_is_read(): void
    {
        $this->actor();

        $this->artifactOf($this->agentActor());

        $domains = array_diff(config('journal.domains'), [ArtifactsDomain::class]);

        config(['journal.domains' => array_values($domains)]);

        $this->restartDomains();

        $queries = $this->questionsOf(function (): void {
            $this->app->make(GoneRecordCleaner::class)();

            $this->app->make(RecordPruner::class)();
        });

        $this->assertSame([], array_filter($queries, str_contains(?, '"artifact')));
    }
}
