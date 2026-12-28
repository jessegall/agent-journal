<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Options\None;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\ApproveScript\ApproveScriptCommand;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Events\ScriptApproved;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Models\Script;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApproveScriptCommand::class)]
final class ApproveScriptTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_user_approves_what_an_agent_wrote_for_others_and_no_agent_does(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $scriptId = $this->asActor($agent, fn (): string => $this->scriptFor('Agent'));
        $approval = new ApproveScriptCommand($scriptId, $this->newestRevisionOf($scriptId));

        $this->assertTrue($this->needsApproval($scriptId));
        $this->asActor($agent, fn () => $this->assertThrows(fn () => $this->dispatch($approval), ScriptRefused::class));
        $this->assertTrue($this->needsApproval($scriptId));

        $this->recordEvents();
        $this->dispatch($approval);

        $this->assertFalse($this->needsApproval($scriptId));
        $this->assertRaised(ScriptApproved::class);
    }

    public function test_a_version_saved_after_the_user_looked_is_not_approved_with_the_one_they_saw(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $scriptId = $this->asActor($agent, fn (): string => $this->scriptFor('Agent'));
        $seen = new ApproveScriptCommand($scriptId, $this->newestRevisionOf($scriptId));
        $source = str_replace('"Hi"', '"Something else"', Script::query()->findOrFail($scriptId)->source);

        $this->asActor($agent, fn () => $this->dispatch(
            new UpdateScriptCommand($scriptId, None::create(), UpdateScriptData::new(source: $source)),
        ));

        $this->recordEvents();
        $this->assertThrows(fn () => $this->dispatch($seen), ScriptRefused::class);

        $this->assertTrue($this->needsApproval($scriptId));
        $this->assertNotRaised(ScriptApproved::class);

        $this->dispatch(new ApproveScriptCommand($scriptId, $this->newestRevisionOf($scriptId)));

        $this->assertFalse($this->needsApproval($scriptId));
    }

    public function test_what_a_user_wrote_and_what_an_agent_wrote_for_itself_need_no_approval(): void
    {
        $this->actor();

        $scriptId = $this->asActor($this->agentActor(), fn (): string => $this->scriptFor('Me'));

        $this->assertFalse($this->needsApproval($scriptId));
        $this->assertFalse($this->needsApproval($this->scriptFor('Any')));
    }

    /**
     * A saved script for the scope, by whoever acts now.
     */
    private function scriptFor(string $scope): string
    {
        $source = "GLOBAL SCOPE Journal.Actors.Scope.{$scope}\n\nON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Hi\"\nEND\n";
        $data = CreateScriptData::new(name: "For {$scope}", source: $source);

        return $this->dispatch(new CreateScriptCommand(None::create(), $data))->id;
    }

    /**
     * The version a user sees who opens the script now.
     */
    private function newestRevisionOf(string $scriptId): string
    {
        return Script::query()->findOrFail($scriptId)->firstNewestRevision()->get()->id;
    }

    private function needsApproval(string $scriptId): bool
    {
        return Script::query()->findOrFail($scriptId)->needsApproval();
    }
}
