<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Support;

use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\Resources\ScriptTestRunResource;
use Domain\Scripts\ScriptsApi;

/**
 * Makes a script that greets on a prompt and holds a stop without the word done, and runs its tests.
 */
trait SeedsScripts
{
    /**
     * The greeting.
     */
    private const string GREETING = 'Read the diff.';

    /**
     * The source.
     */
    private const string SOURCE = <<<'SCRIPT'
        ON Journal.Agents.Hooks.PromptSubmitted AS hook
          SEND "Read the diff."
        END

        ON Journal.Agents.Hooks.StopRequested AS hook
          IF hook.closingWords IS NOT "done"
            DENY "Finish first."
          END
          REQUIRE hook.closingWords IS "done"
          DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: "01ARZ3NDEKTSV4RRFFQ69G5FAV", body: hook.closingWords)
        END
        SCRIPT;

    /**
     * A saved script.
     */
    protected function script(string $source = self::SOURCE): ScriptResource
    {
        return $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => $source,
        ]));
    }

    /**
     * A test run of the script on the cases.
     *
     * @param  ScriptResource  $script
     * @param  list<array<string, mixed>>  $cases
     * @return ScriptTestRunResource
     */
    protected function testRunOf(ScriptResource $script, array $cases): ScriptTestRunResource
    {
        $data = CreateScriptTestRunData::from(['cases' => $cases]);

        return $this->dispatch(new CreateScriptTestRunCommand($script->id, $data));
    }

    /**
     * A case in which the script gives its greeting.
     *
     * @return array<string, mixed>
     */
    protected function greetingCase(): array
    {
        return [
            'trigger' => 'Journal.Agents.Hooks.PromptSubmitted',
            'situation' => 'a question',
            'expected' => 'output',
            'expectedText' => self::GREETING,
            'values' => [
                'prompt' => 'Hello',
            ],
        ];
    }

    /**
     * A case the script fails: it holds the stop, where nothing is expected.
     *
     * @return array<string, mixed>
     */
    protected function failingCase(): array
    {
        return [
            'trigger' => 'Journal.Agents.Hooks.StopRequested',
            'situation' => 'a stop halfway',
            'expected' => 'nothing',
            'values' => [
                'closingWords' => 'halfway',
            ],
        ];
    }
}
