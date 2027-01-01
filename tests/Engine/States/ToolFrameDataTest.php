<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Data\FolderReachData;
use App\Engine\States\Data\RefusedCommandData;
use App\Engine\States\Data\SharedRefusalData;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolFrameData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Enums\ToolRuleType;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CardResponse;
use Tests\Support\EngineTestCase;

/**
 * Keeps the answers of PHP to many cards and tools in one file, which the program in Rust has to answer the same
 * (rust/hooks/tests/card.rs).
 */
#[TestSubject(ToolFrameData::class)]
final class ToolFrameDataTest extends EngineTestCase
{
    private const string FILE = __DIR__.'/../../Fixtures/ToolCards/cases.json';

    /**
     * Set to write the file anew, after a change of what a card says.
     */
    private const string WRITES = 'WRITE_TOOL_CARD_CASES';

    public function test_the_kept_answers_are_those_a_card_gives(): void
    {
        $cases = [];

        foreach (self::cards() as $cardName => $card) {
            foreach (self::tools() as $toolName => $tool) {
                $cases[] = self::caseOf("{$cardName}, {$toolName}", $card, $tool);
            }
        }

        $written = json_encode($cases, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";

        if (getenv(self::WRITES) !== false) {
            file_put_contents(self::FILE, $written);
        }

        $this->assertStringEqualsFile(self::FILE, $written, 'Run this test with '.self::WRITES.'=1 and test Rust again.');
    }

    public function test_the_card_keeps_the_written_command_pattern_and_required_option(): void
    {
        $pattern = new RefusedCommandData(
            'gh',
            ['api'],
            'Use the release approval.',
            option: new Some('--method'),
            optionValue: new Some('POST'),
            operandContains: new Some('/releases'),
        );

        $rule = ToolRuleData::refusedCommands([$pattern]);
        $card = self::cardOf([$rule]);
        $wire = json_decode($card->toJson(), true, flags: JSON_THROW_ON_ERROR);
        $saved = ToolCardData::from($wire);

        $this->assertSame($pattern->toArray(), $saved->frames[0]->rules[0]->refusedCommands[0]->toArray());
        $this->assertSame('refused_commands', $wire['frames'][0]['rules'][0]['type']);
    }

    /**
     * A card for each type of rule and each condition.
     *
     * @return array<string, ToolCardData>
     */
    private static function cards(): array
    {
        $everyTool = ToolConditionData::everyTool();
        $writes = ToolConditionData::ofTypes(ToolType::Write);
        $shell = ToolConditionData::ofTypes(ToolType::Shell);
        $tasks = ToolConditionData::ofJournalTools(['tasks_index', 'tasks_update']);
        $opened = $everyTool->exceptGiven(['messages_read' => 'message'], ['message-1']);

        return [
            'no rules' => self::cardOf(),
            'a text for every tool' => self::cardOf([ToolRuleData::text('one', 'A message waits.')]),
            'two texts and a refusal' => self::cardOf(
                [ToolRuleData::text('one', 'A message waits.'), ToolRuleData::text('two', 'Half full.')],
                [ToolRuleData::deny($everyTool, '<<tool>> has to wait.'), ToolRuleData::text('three', 'Seen too.')],
                [ToolRuleData::text('four', 'Seen as well.')],
            ),
            'refusals of three states' => self::cardOf(
                [ToolRuleData::deny($everyTool, 'Read first.'), ToolRuleData::deny($shell, 'No shell.')],
                [ToolRuleData::allow($shell)],
                [ToolRuleData::deny($everyTool, 'Read first.')],
                [ToolRuleData::deny($everyTool, 'Answer first.')],
            ),
            'a stop below a refusal' => self::cardOf(
                [ToolRuleData::deny($everyTool, 'Read first.')],
                [ToolRuleData::stop('Stopped.')],
                [ToolRuleData::deny($everyTool, 'Never shown.')],
            ),
            'a stop over a refusal' => self::cardOf(
                [
                    ToolRuleData::deny($everyTool, 'First.'),
                    ToolRuleData::deny($everyTool, 'Second.'),
                    ToolRuleData::stop('Stopped.'),
                ],
            ),
            'allowed before a refusal' => self::cardOf([ToolRuleData::allow($shell)], [
                ToolRuleData::deny($everyTool, 'No.'),
            ]),
            'an agent that stays in its folder' => self::cardOf(
                [ToolRuleData::staysInFolder(self::reach(), 'Stay in <<folder>>, not <<paths>>.')],
                [ToolRuleData::text('one', 'A message waits.')],
            ),
            'only some tools of the journal' => self::cardOf([ToolRuleData::deny($tasks, '<<tool>> is not yours.')]),
            'every tool of the journal but some' => self::cardOf([
                ToolRuleData::deny(ToolConditionData::everyJournalTool()->exceptJournalTools(['messages_read']), 'Only talk.'),
            ]),
            'tools of the program' => self::cardOf([
                ToolRuleData::deny($everyTool->ofDriver()->exceptToolSearch(), 'Read first.'),
            ]),
            'a message that is opened' => self::cardOf([ToolRuleData::deny($opened, 'Answer message-1 first.')]),
            'a refusal that lifts once read' => self::cardOf(
                [ToolRuleData::denyUntil($everyTool, 'Read first.', 'skill-1')],
                [ToolRuleData::denyUntil($shell, 'Read it first too.', 'skill-2')],
                [ToolRuleData::deny($everyTool, 'Read first.')],
            ),
            'an input that begins with a value' => self::cardOf([ToolRuleData::deny(
                ToolConditionData::ofJournalTools(['messages_read'])->withInputBeginning('message', 'message-'),
                'Read first.',
            )]),
            'an input that is one of a set' => self::cardOf([ToolRuleData::deny(
                $everyTool->withInputAmong('url', ['https://example.com']),
                'Read first.',
            )]),
            'a tool of a driver by name' => self::cardOf([ToolRuleData::deny(
                ToolConditionData::ofDriverTools(['mcp__other__tasks_index', 'Bash']),
                'Read first.',
            )]),
            'a written file by its ending' => self::cardOf([ToolRuleData::deny(
                $writes->writingEndings(['.go', '.md']),
                'Read first.',
            )]),
            'a refusal shared by two states' => self::cardOf(
                [self::waiting($writes, 'a', ['a', 'b'], 'before you use <<tool>>')],
                [self::waiting($writes, 'c', ['c', 'b'], 'before you write a .go file')],
            ),
            'only in two folders' => self::cardOf([
                ToolRuleData::deny($writes->changingOutside(['/work/app', '/work/docs']), '<<file>> is outside your folders.'),
            ]),
        ];
    }

    /**
     * A refusal of the tools until the items are read, told as one with the others like it.
     *
     * @param  ToolConditionData  $condition
     * @param  string  $key
     * @param  list<string>  $items
     * @param  string  $reason
     * @return ToolRuleData
     */
    private static function waiting(ToolConditionData $condition, string $key, array $items, string $reason): ToolRuleData
    {
        $shared = new SharedRefusalData('Read these: <<items>><<reasons>>.', $items, [$reason]);

        return ToolRuleData::deny($condition, '')->heldUntil($key, $shared);
    }

    /**
     * A tool of each sort, some with what decides about them.
     *
     * @return array<string, HookCall>
     */
    private static function tools(): array
    {
        return [
            'a shell command' => self::callOf('Bash', ToolType::Shell, ['command' => 'mvn verify']),
            'a file inside' => self::callOf('Edit', ToolType::Write, ['file_path' => '/work/app/a.go'], [
                '/work/app/a.go',
            ]),
            'a file outside' => self::callOf('Write', ToolType::Write, [], ['/work/docs/a.md', '/work/apple/b.md']),
            'a file that is read' => self::callOf('Read', ToolType::Read, ['file_path' => '/etc/hosts']),
            'the web' => self::callOf('WebFetch', ToolType::Web, ['url' => 'https://example.com']),
            'a search for tools' => self::callOf('ToolSearch', ToolType::Read, ['query' => 'tasks'], isToolSearch: true),
            'the tasks' => self::callOf('mcp__journal__tasks_index', ToolType::Journal, ['page' => 1]),
            'that message' => self::callOf('mcp__journal__messages_read', ToolType::Journal, [
                'message' => 'message-1',
            ]),
            'another message' => self::callOf('mcp__journal__messages_read', ToolType::Journal, [
                'message' => 'message-2',
            ]),
            'a file through the journal' => self::callOf('mcp__journal__folder_write', ToolType::Write, [
                'path' => 'a.md',
            ]),
            'a tool of another server' => self::callOf('mcp__other__tasks_index', ToolType::Other, []),
            'a tool without a name' => new HookCall(HookType::ToolRequested->value, ['tool_input' => []], ToolType::Other),
        ];
    }

    /**
     * Where an agent may go that has to stay in its folder.
     */
    private static function reach(): FolderReachData
    {
        return FolderReachData::from([
            'folder' => '/work/app',
            'startFolder' => '/work/app',
            'copiesFolder' => 'copies',
            'home' => '/home/ada',
            'openFolders' => ['/tmp'],
            'namedFolders' => ['/home/ada/plans'],
            'readsOutside' => false,
            'outputFolders' => ['output'],
            'driverFolders' => ['.tool'],
        ]);
    }

    /**
     * A card with the rules of each state, the top one first.
     *
     * @param  list<ToolRuleData>  ...$frames
     * @return ToolCardData
     */
    private static function cardOf(array ...$frames): ToolCardData
    {
        $made = array_map(static fn (array $rules): ToolFrameData => new ToolFrameData($rules), array_values($frames));

        return new ToolCardData(
            '01jzzzzzzzzzzzzzzzzzzzzzzz',
            $made,
            refusalsTitle: new Some(__('core.prompts.refusals')),
            catchingUp: new Some(__('core.prompts.catching_up')),
        );
    }

    /**
     * @param  string  $name
     * @param  ToolType  $type
     * @param  array<string, mixed>  $input
     * @param  list<string>  $targetFiles
     * @param  bool  $isToolSearch
     * @return HookCall
     */
    private static function callOf(
        string $name,
        ToolType $type,
        array $input,
        array $targetFiles = [],
        bool $isToolSearch = false,
    ): HookCall {
        return new HookCall(
            HookType::ToolRequested->value,
            ['tool_input' => $input],
            $type,
            $targetFiles,
            isToolSearch: $isToolSearch,
            toolName: Option::fromValue($name),
        );
    }

    /**
     * The card and the tool as the program in Rust reads them, with the answer of PHP; none when it is left to the states.
     *
     * @param  string  $name
     * @param  ToolCardData  $card
     * @param  HookCall  $tool
     * @return array<string, mixed>
     */
    private static function caseOf(string $name, ToolCardData $card, HookCall $tool): array
    {
        $response = CardResponse::of($card, $tool)
            ->map(static fn (HookResponse $given): array => [
                'decision' => $given->decision->value,
                'reason' => Option::plainValueOf($given->reason),
                'context' => Option::plainValueOf($given->context),
                'textKeys' => self::keysIn($card, $given),
                'refusalKeys' => self::refusalKeysIn($card, $tool, $given),
            ]);

        return [
            'name' => $name,
            'card' => json_decode($card->toJson(), true, flags: JSON_THROW_ON_ERROR),
            'tool' => [
                'name' => Option::plainValueOf($tool->toolName),
                'type' => $tool->toolType->value,
                'targetFiles' => $tool->targetFiles,
                'isToolSearch' => $tool->isToolSearch,
                'input' => $tool->payload['tool_input'],
            ],
            'response' => Option::plainValueOf($response),
        ];
    }

    /**
     * The keys of the refusals that stand in the response.
     *
     * @param  ToolCardData  $card
     * @param  HookCall  $tool
     * @param  HookResponse  $response
     * @return list<string>
     */
    private static function refusalKeysIn(ToolCardData $card, HookCall $tool, HookResponse $response): array
    {
        $reason = $response->reason->getOrElse('');
        $keys = [];

        foreach ($card->frames as $frame) {
            foreach ($frame->rules as $rule) {
                $words = $rule->shared
                    ->map(static fn (SharedRefusalData $shared): string => $shared->items[0])
                    ->getOrElse($rule->textFor($tool)->getOrElse(''));

                $isShown = $rule->type->is(ToolRuleType::Deny)
                    && $rule->appliesTo($tool)
                    && str_contains($reason, $words);

                if ($isShown) {
                    array_push($keys, ...$rule->key);
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * The keys of the texts that stand in the response.
     *
     * @param  ToolCardData  $card
     * @param  HookResponse  $response
     * @return list<string>
     */
    private static function keysIn(ToolCardData $card, HookResponse $response): array
    {
        $lines = explode("\n", $response->context->getOrElse(''));
        $keys = [];

        foreach ($card->frames as $frame) {
            foreach ($frame->rules as $rule) {
                if ($rule->type->is(ToolRuleType::Text) && in_array($rule->text->getOrElse(''), $lines, true)) {
                    array_push($keys, ...$rule->key);
                }
            }
        }

        return $keys;
    }
}
