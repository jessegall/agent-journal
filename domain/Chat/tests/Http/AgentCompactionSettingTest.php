<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use App\Http\Data\ReaderChoiceData;
use Domain\Chat\Http\AgentCompactionSetting;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AgentCompactionSetting::class)]
final class AgentCompactionSettingTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_compacts_after_the_window_chosen_in_its_menu(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();
        $choices = $this->choicesOf($actorId);

        $this->assertSame([true, false, false, false, false, false, false, false], array_column($choices, 'isCurrent'));

        $this->from('/chats')->post($choices[2]->action->href->get())->assertRedirect('/chats');

        $this->assertDatabaseHas('agents', ['actor_id' => $actorId, 'compact_window' => 500000]);
        $this->assertSame(
            [false, false, true, false, false, false, false, false],
            array_column($this->choicesOf($actorId), 'isCurrent'),
        );
    }

    /**
     * @param  string  $actorId
     * @return list<ReaderChoiceData>
     */
    private function choicesOf(string $actorId): array
    {
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($actorId))->sole();

        return $this->app->make(AgentCompactionSetting::class)->settingOf($agent)->get()->choices;
    }
}
