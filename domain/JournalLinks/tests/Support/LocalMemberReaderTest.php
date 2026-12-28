<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\JournalLinks\Support\LocalMemberReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(LocalMemberReader::class)]
final class LocalMemberReaderTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_user_and_the_newest_nineteen_agents_are_read_from_a_hundred_candidates(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agents'));
        $ids = $this->fillAgentsFrom($agent);
        $hydrated = 0;

        Event::listen('eloquent.retrieved: '.Agent::class, static function () use (&$hydrated): void {
            $hydrated++;
        });

        $members = $this->app->make(LocalMemberReader::class)->among([...$ids, $user->actorId()]);
        $latest = array_slice(array_reverse($ids), 0, 19);

        $this->assertSame([$user->actorId(), ...$latest], array_column($members, 'id'));
        $this->assertSame(19, $hydrated);
    }

    /**
     * The actors of a hundred agents, in creation order.
     *
     * @param  AgentResource  $agent
     * @return list<string>
     */
    #[WritesRecords('more member agents than commands make in one test')]
    private function fillAgentsFrom(AgentResource $agent): array
    {
        $template = (array) DB::table('agents')->where('id', $agent->id)->sole();
        $actor = (array) DB::table('actors')->where('id', $agent->actorId())->sole();
        $actors = [];
        $agents = [];
        $ids = [$agent->actorId()];

        foreach (range(1, 99) as $offset) {
            $actorId = (string) Str::ulid();
            $ids[] = $actorId;
            $actors[] = array_replace($actor, ['id' => $actorId]);
            $agents[] = array_replace($template, [
                'id' => (string) Str::ulid(),
                'actor_id' => $actorId,
                'number' => $template['number'] + $offset,
            ]);
        }

        DB::table('actors')->insert($actors);
        DB::table('agents')->insert($agents);

        return $ids;
    }
}
