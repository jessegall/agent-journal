<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScriptTestRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Dtos\TestedSource;
use Domain\Scripts\Language\ScriptTester;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptTestRun;

#[Handles(CreateScriptTestRunCommand::class)]
final readonly class CreateScriptTestRunHandler extends CommandHandler
{
    public function __construct(private ScriptTester $tester) {}

    /**
     * Runs the cases on the working copy and keeps them as the script's next test run.
     */
    public function handle(Script $script, Actor $actor, CreateScriptTestRunData $data): ScriptTestRun
    {
        $source = new TestedSource($data->text, $script->source);
        $results = $this->tester->resultsOf($source->compiled(), $data->cases);

        return $script->createTestRun($actor, $source, $results);
    }
}
