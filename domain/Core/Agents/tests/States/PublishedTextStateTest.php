<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\States\PublishedTextState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishedTextState::class)]
final class PublishedTextStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_session_starts_with_one_line_and_holds_the_tools_until_the_overview_was_read(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();
        $line = __('agents.prompts.read_overview', ['tool' => ReadOverviewTool::NAME]);
        $refusal = __('agents.prompts.read_overview_first', ['tool' => ReadOverviewTool::NAME]);

        $start = $this->dispatch(
            new ListenHookCommand($agent->actorId(), HookCall::ofHookType(HookType::SessionStarted)),
        );

        $this->assertSame($line, $start->context->get());
        $this->assertSame($refusal, $this->answerTo($agent, 'PreToolUse', 'Bash', ToolType::Shell)->reason->get());

        $overview = 'mcp__journal__'.ReadOverviewTool::NAME;

        $this->assertTrue($this->answerTo($agent, 'PreToolUse', $overview, ToolType::Journal)->reason->isEmpty());

        $this->answerTo($agent, 'PostToolUse', $overview, ToolType::Journal);

        $this->assertTrue($this->answerTo($agent, 'PreToolUse', 'Bash', ToolType::Shell)->reason->isEmpty());
    }

    public function test_a_version_published_between_two_tools_is_seen_by_the_state_that_lives_on(): void
    {
        $this->actor();
        $agent = $this->terminalAgent();
        $texts = self::publishedTexts();
        $this->app->instance(PublishedTextReader::class, $texts);

        $state = $this->app->make(StateBuilder::class)->build(PublishedTextState::class, [], $agent->actorId());
        $call = HookCall::ofHookType(HookType::ToolRequested);

        $state->onSessionStarted(HookCall::ofHookType(HookType::SessionStarted));
        $state->onToolRequested($call);

        $this->assertSame([], iterator_to_array($state->toolRules(new ToolCaller()), false));

        $texts->publish('Deploy only from the main branch.');
        $state->onToolRequested($call);

        $this->assertCount(1, iterator_to_array($state->toolRules(new ToolCaller()), false));
    }

    public function test_a_newer_text_is_read_once_and_gone_after_it_was_given(): void
    {
        $this->actor();
        $agent = $this->terminalAgent();
        $texts = self::publishedTexts();
        $this->app->instance(PublishedTextReader::class, $texts);

        $state = $this->app->make(StateBuilder::class)->build(PublishedTextState::class, [], $agent->actorId());
        $call = HookCall::ofHookType(HookType::ToolRequested);

        $state->onSessionStarted(HookCall::ofHookType(HookType::SessionStarted));
        $texts->publish('Deploy only from the main branch.');
        $state->onToolRequested($call);

        [$rule] = iterator_to_array($state->toolRules(new ToolCaller()), false);
        $state->onToolRequested($call);
        iterator_to_array($state->toolRules(new ToolCaller()), false);

        $this->assertSame(1, $texts->pinnedReads);

        $state->releaseTexts([$rule->key->get()]);

        $this->assertSame([], iterator_to_array($state->toolRules(new ToolCaller()), false));
    }

    /**
     * Published texts of which a newer version can be put in use.
     */
    private static function publishedTexts(): PublishedTextReader
    {
        return new class implements PublishedTextReader
        {
            public int $pinnedReads = 0;

            private string $text = 'Test before you commit.';

            public function publish(string $text): void
            {
                $this->text = $text;
            }

            #[Override]
            public function textOf(string $actorId): Option
            {
                return new Some($this->text);
            }

            #[Override]
            public function pinnedTextOf(string $actorId): Option
            {
                $this->pinnedReads++;

                return new Some($this->text);
            }

            #[Override]
            public function versionOf(string $actorId): Option
            {
                return new Some(hash('sha256', $this->text));
            }
        };
    }

    /**
     * The answer to the agent's driver at a hook of the tool.
     */
    private function answerTo(Actor $agent, string $event, string $tool, ToolType $type): HookResponse
    {
        $call = new HookCall(
            $event,
            [],
            $type,
            toolName: new Some($tool),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
