<?php

declare(strict_types=1);

namespace Tests\Skills;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Mcp\Attributes\RequiresSkill;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Jobs\WriteShippedSkills;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillReader;
use Domain\Skills\Shipping\ShippedSkillWriter;
use Domain\Skills\Support\ToolSkillReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolSkillReader::class)]
final class ToolSkillReaderTest extends EngineTestCase
{
    use ReadsOverview;
    use SeedsAccounts;

    public function test_a_tool_waits_until_its_skill_was_read_in_this_session(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();

        new WriteShippedSkills()->handle($this->app->make(ShippedSkillWriter::class));

        $documents = Skill::query()->shippedAs('documents')->sole()->id;

        $this->assertStringContainsString($documents, $this->refusalOf($agent, 'documents_create')->get());
        $this->assertTrue($this->refusalOf($agent, 'documents_read')->isEmpty());
        $this->assertTrue($this->refusalOf($agent, 'tasks_create')->isEmpty());

        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$documents])));

        $this->assertTrue($this->refusalOf($agent, 'documents_create')->isEmpty());
        $this->assertTrue($this->refusalOf($agent, 'documents_update')->isEmpty());
        $this->assertTrue($this->refusalOf($agent, 'plans_create')->isDefined());

        $this->dispatch(new ListenHookCommand($agent->actorId(), HookCall::ofHookType(HookType::SessionStarted)));
        $this->readOverviewAs($agent);

        $this->assertStringContainsString($documents, $this->refusalOf($agent, 'documents_create')->get());
    }

    public function test_every_skill_a_tool_requires_ships_with_the_journal(): void
    {
        $classes = $this->app->make(ToolIndex::class)->classes();
        $keys = array_map(static fn (string $class): array => [...RequiresSkill::keyOf($class)], $classes);
        $required = array_merge(...$keys);
        $shipped = array_map(
            static fn (ShippedSkillData $skill): string => $skill->key,
            $this->app->make(ShippedSkillReader::class)->all(),
        );

        $this->assertNotSame([], $required);
        $this->assertSame([], array_diff($required, $shipped));
    }

    /**
     * Why the agent may not use the tool of the journal now; none when it may.
     *
     * @return Option<string>
     */
    private function refusalOf(Actor $agent, string $tool): Option
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Journal,
            toolName: new Some("mcp__journal__{$tool}"),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call))->reason;
    }
}
