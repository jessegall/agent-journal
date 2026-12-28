<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CompileScript;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Dto\ScriptVocabulary;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Jobs\SendScriptText;
use Domain\Scripts\Language\ScriptRegistry;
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
        // Before the event of the change, which has others read the scripts.
        yield new RaiseCompiledScriptsVersion();

        $hasStopped = $script->compileAgain(ScriptVocabulary::of($this->registry));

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
        $text = __('scripts.missing.notice', [
            'name' => $script->name,
            'words' => implode(', ', $script->missing),
        ]);

        $occurrenceKey = 'missing:'.$command->scriptId.':'.implode(',', $script->missing);

        $delivery = ScriptDeliveryData::forOccurrence($occurrenceKey)->forScript($script->name);

        foreach ($command->writerType->flatMap($this->registry->recipientOf(...)) as $recipient) {
            yield new SendScriptText($recipient::class, $script->actor_id, $delivery, $text);
        }
    }
}
