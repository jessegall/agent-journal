<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CompileScript;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\Scripting\ScriptRegistry;
use Domain\Scripts\Dto\ScriptVocabulary;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptNameResolver;
use Domain\Scripts\Models\Script;
use Generator;

#[Handles(CompileScriptCommand::class)]
final readonly class CompileScriptHandler extends CommandHandler
{
    public function __construct(private ScriptRegistry $registry) {}

    /**
     * Compiles the script again, has every process load the scripts again, and notifies its writer once when it stopped
     * running.
     *
     * @param  CompileScriptCommand  $command
     * @param  Script  $script
     * @return Generator<int, mixed, mixed, Script>
     */
    public function handle(CompileScriptCommand $command, Script $script): Generator
    {
        $hasStopped = $script->compileAgain(ScriptVocabulary::of($this->registry));

        yield new RaiseCompiledScriptsVersion();

        if ($hasStopped) {
            yield from $this->noticeTo($command, $script);
        }

        return $script;
    }

    /**
     * The notice to the writer that the script stopped running, sent as the writer's type of actor gets a script's
     * text.
     *
     * @param  CompileScriptCommand  $command
     * @param  Script  $script
     * @return Generator<mixed, mixed>
     */
    private function noticeTo(CompileScriptCommand $command, Script $script): Generator
    {
        $text = __('scripts.missing.notice', ['name' => $script->name, 'words' => implode(', ', $script->missing)]);

        $occurrenceKey = 'missing:'.$command->scriptId.':'.implode(',', $script->missing);

        $objects = [
            'actor' => [
                'id' => $script->actor_id,
            ],
        ];

        $names = ScriptNameResolver::ofRegistry($this->registry);
        $scriptDelivery = ScriptDelivery::forOccurrence($occurrenceKey)->forScript($script->name);

        foreach ($command->writerType->flatMap($this->registry->recipientOf(...)) as $recipient) {
            $run = new ScriptEvaluation($objects, $names, $scriptDelivery, [], new Some($recipient));

            yield $recipient->send($run, $text);
        }
    }
}
