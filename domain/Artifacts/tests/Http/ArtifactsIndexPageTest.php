<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Http\Pages\ArtifactsIndexPage;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactsIndexPage::class)]
final class ArtifactsIndexPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsArtifacts;

    private Actor $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->actor();
    }

    public function test_it_lists_the_artifacts_the_last_changed_first_with_type_and_maker(): void
    {
        $agent = $this->agentActor();

        $this->artifactOf($agent, 'Older');

        $this->travel(1)->minutes();

        $newest = $this->artifactOf($agent, 'Findings', ArtifactType::Report);

        $this->get(route('artifacts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('artifacts/Index')
            ->where('frame.title', 'Artifacts')
            ->has('results.items', 2)
            ->where('results.total', 2)
            ->where('results.items.0.key', $newest->id)
            ->where('results.items.0.type', 'Report')
            ->where('results.items.0.maker', $agent->name()));
    }

    public function test_the_filter_keeps_one_type(): void
    {
        $agent = $this->agentActor();

        $this->artifactOf($agent, 'Screens');
        $this->artifactOf($agent, 'Findings', ArtifactType::Report);

        $this->get(route('artifacts.index', ['filter' => 'reports']))->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->has('results.items', 1)
                ->where('results.items.0.label', 'Findings'),
        );
    }

    public function test_many_makers_are_named_with_the_queries_of_one(): void
    {
        $this->artifactOf($this->agentActor(), 'Screens');
        $this->openList();

        $forOne = $this->queriesOn('agents', $this->openList(...));

        foreach (range(1, 4) as $number) {
            $this->artifactOf($this->agentActor(), "Screens {$number}");
        }

        $this->assertCount(count($forOne), $this->queriesOn('agents', $this->openList(...)));
    }

    public function test_a_second_user_finds_nothing_also_after_a_share_ended(): void
    {
        $artifact = $this->artifactOf($this->agentActor());
        $other = $this->actor();
        $audience = Audience::ofActor($other->actorId());

        $this->asActor($this->owner, function () use ($artifact, $audience): void {
            $this->dispatch(new ShareRecordCommand("artifact:{$artifact->id}", $audience));
            $this->dispatch(new EndRecordShareCommand("artifact:{$artifact->id}", $audience));
        });

        $this->get(route('artifacts.index'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items', [])
            ->where('results.total', 0));
    }

    private function openList(): void
    {
        $this->get(route('artifacts.index'))->assertOk();
    }
}
