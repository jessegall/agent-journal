<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Deprecated\Domains\ScriptCatalogue;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptHandler;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Data\TriggerPolicy;
use Domain\Scripts\Dtos\ParsedHandler;

/**
 * @deprecated
 */
final readonly class ScriptCompiler
{
    public function __construct(
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ScriptDispatch $dispatch,
        private ScriptCatalogue $catalogue,
    ) {}

    /**
     * @param  list<ParsedHandler>  $handlers
     */
    public function compile(ScriptSource $source, array $handlers): CompiledScript
    {
        $graph = new ScriptGraph();
        $handlerEntries = [];

        foreach ($handlers as $handler) {
            $handlerEntries[$handler->trigger->token] = $this->compileHandler($graph, $handler, $source);
        }

        $digest = $source->digest();

        return $graph->compiled($handlerEntries, $digest);
    }

    /**
     * @param  class-string  $input
     */
    private function typedHandler(ScriptGraph $graph, ParsedHandler $handler, string $input): ScriptHandler
    {
        $policy = new TriggerPolicy('delegate', 'delegate', 'delegate');
        $graph->addTerminal($policy->fallthrough);
        $token = $handler->trigger->token;
        $graph->remember('trigger:'.$token, $input);

        $context = CompileContext::forHandler(
            $this->keywords,
            $this->objects,
            $graph,
            [],
            $policy,
            $this->dispatch,
        );

        $inputName = str_starts_with($token, 'EVENT ') ? 'event' : 'hook';
        $context = $context->withInput($input, $inputName, $this->catalogue->fieldTypes($input));

        return new ScriptHandler($context->compileBlock($handler->statements), $policy, $handler->source);
    }

    private function compileHandler(ScriptGraph $graph, ParsedHandler $handler, ScriptSource $source): ScriptHandler
    {
        if ($handler->input !== null) {
            return $this->typedHandler($graph, $handler, $handler->input);
        }

        $trigger = $handler->trigger;
        $policy = $this->keywords->trigger($trigger)->policy();
        $owner = $this->keywords->get($trigger->token)->owner;

        $graph->remember('trigger:'.$trigger->token, [$owner, $trigger->implementation, $policy]);

        $graph->addTerminal($policy->fallthrough);
        $graph->addTerminal($policy->failure);
        $graph->addTerminal($policy->returnToActor);

        $context = CompileContext::forHandler(
            $this->keywords,
            $this->objects,
            $graph,
            $source->definitions(),
            $policy,
            $this->dispatch,
        );

        $entry = $context->compileBlock($handler->statements);

        return new ScriptHandler(
            $entry,
            $policy,
            $handler->source,
        );
    }
}
