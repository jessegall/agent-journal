<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\ReaderSettingData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Projects\Http\AgentProjectSetting;
use Domain\Projects\Tests\Support\SeedsAgentProjects;

#[Tests(AgentProjectSetting::class)]
final class AgentProjectSettingTest extends EngineTestCase
{
    use SeedsAgentProjects;

    public function test_choosing_a_project_in_the_dropdown_has_the_agent_work_there(): void
    {
        $this->actor();

        $atlas = $this->readyProject('/projects/atlas');
        $agent = $this->agentWithProjects($atlas, $this->readyProject('/projects/hermes'));
        $choices = $this->settingOf($agent)->choices;

        $this->assertSame([true, false, false], array_column($choices, 'isCurrent'));
        $this->assertSame(route('projects.agents', $agent->id), $choices[2]->action->href->get());

        $this->travel(1)->minutes();
        $this->from('/chats')->post($choices[1]->action->href->get())->assertRedirect('/chats');

        $this->assertSame($atlas->id, $this->checkoutsOf($agent)[0]->project_id);
    }

    public function test_an_agent_without_a_project_shows_so_and_can_still_get_one(): void
    {
        $this->actor();

        $choices = $this->settingOf($this->agentWithProjects())->choices;

        $this->assertCount(1, $choices);
        $this->assertSame(__('projects.agent_setting.none'), $choices[0]->label);
        $this->assertTrue($choices[0]->isCurrent);
    }

    /**
     * The project setting in the agent's pop-up.
     */
    private function settingOf(AgentResource $agent): ReaderSettingData
    {
        return $this->app->make(AgentProjectSetting::class)->settingOf($agent)->get();
    }
}
