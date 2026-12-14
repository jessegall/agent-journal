<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScriptTestRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\Scripting\ScriptBindingRegistry;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Dtos\ScriptAccess;
use Domain\Scripts\Dtos\TestedSource;
use Domain\Scripts\Language\ScriptTester;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptTestRun;
use PhpOption\None;

#[Handles(CreateScriptTestRunCommand::class)]
final readonly class CreateScriptTestRunHandler extends CommandHandler
{
    public function __construct(private ScriptTester $tester, private ScriptBindingRegistry $bindings) {}

    /**
     * Runs the cases on the working copy and keeps them as the script's next test run.
     */
    public function handle(Script $script, Actor $actor, CreateScriptTestRunData $data): ScriptTestRun
    {
        $source = new TestedSource($data->text, $script->source, $this->accessOf($actor, $script));
        $results = $this->tester->resultsOf($source->compiled(), $data->cases);

        return $script->createTestRun($actor, $results, $source);
    }

    /**
     * What the test run needs to know about its writer.
     */
    private function accessOf(Actor $actor, Script $script): ScriptAccess
    {
        $isEditAllowed = $script->binding()->map(fn (RecordReference $record): bool => $this->bindings->canEdit($actor, $record))->getOrElse(true);

        return ScriptAccess::from(['seenSource' => None::create(), 'isEditAllowed' => $isEditAllowed]);
    }
}
