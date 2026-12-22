<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Publishing;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Models\User;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Publishing\PluginSkillSource;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PluginSkillSource::class)]
final class PluginSkillSourceTest extends EngineTestCase
{
    private const string PROJECT = '01JPROJECTAAAAAAAAAAAAAAAA';

    private const string CHECKOUT = '01JCHECKOUTAAAAAAAAAAAAAAA';

    /**
     * @var Option<string>
     */
    private Option $workingCheckout;

    /**
     * @var Option<string>
     */
    private Option $workingProject;

    public function test_the_skill_reaches_the_agent_only_in_the_project_and_checkout_it_is_on_for_until_revoked(): void
    {
        [$pluginId, $releaseId, $agent] = $this->switchedOnPlugin();

        $this->workingProject = new Some(self::PROJECT);
        $this->workingCheckout = new Some(self::CHECKOUT);
        $this->assertCount(1, $this->filesOf($agent));
        $this->assertStringContainsString('Code Commandments', $this->filesOf($agent)[0]->text);

        $this->workingCheckout = new Some('01JOTHERCHECKOUTAAAAAAAAAA');
        $this->assertSame([], $this->filesOf($agent));

        $this->workingProject = None::create();
        $this->assertSame([], $this->filesOf($agent));

        $this->workingProject = new Some(self::PROJECT);
        $this->workingCheckout = new Some(self::CHECKOUT);
        $this->dispatch(new RevokePluginReleaseCommand($pluginId, $releaseId));
        $this->assertSame([], $this->filesOf($agent));
    }

    public function test_one_agent_moving_to_another_project_loses_the_skill_and_gets_it_back_on_return(): void
    {
        [, , $agent] = $this->switchedOnPlugin();

        $this->workingProject = new Some('01JSECONDPROJECTAAAAAAAAAA');
        $this->workingCheckout = new Some('01JSECONDCHECKOUTAAAAAAAAA');
        $this->assertSame([], $this->filesOf($agent));

        $this->workingProject = new Some(self::PROJECT);
        $this->workingCheckout = new Some(self::CHECKOUT);
        $this->assertCount(1, $this->filesOf($agent));
    }

    /**
     * The files the source gives the agent now.
     *
     * @return list<AgentFile>
     */
    private function filesOf(User $agent): array
    {
        $files = $this->app->make(PluginSkillSource::class)->filesFor(PublicationRequest::of($agent));

        return iterator_to_array($files, false);
    }

    /**
     * The shipped plugin staged, approved and switched on for the project in its checkout by an owner, and an actor
     * whose working project and checkout the test sets.
     *
     * @return array{string, string, User}
     */
    private function switchedOnPlugin(): array
    {
        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $this->workingProject = None::create();
        $this->workingCheckout = None::create();

        $projects = $this->createStub(ProjectsApi::class);
        $projects->method('findMany')->willReturn(new Collection([$this->createStub(ProjectContract::class)]));
        $this->app->instance(ProjectsApi::class, $projects);

        $working = $this->createStub(WorkingProjectReader::class);
        $working->method('projectOf')->willReturnCallback(fn (): Option => $this->workingProject);
        $working->method('checkoutOf')->willReturnCallback(fn (): Option => $this->workingCheckout);
        $this->app->instance(WorkingProjectReader::class, $working);

        $release = $this->dispatch(new StagePluginReleaseCommand('code-commandments'));
        $pluginId = $release->pluginId;

        $this->dispatch(new ApprovePluginReleaseCommand($pluginId, $release->id, $release->digest));
        $this->dispatch(new SwitchPluginOnCommand($pluginId, $release->id, self::PROJECT, self::CHECKOUT, 0));

        return [$pluginId, $release->id, $owner];
    }
}
