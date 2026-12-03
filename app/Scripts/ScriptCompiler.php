<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Profiles\Enums\DiagnosticCode;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\DispatchOperand;
use App\Scripts\Data\Instruction;
use App\Scripts\Data\ScriptHandler;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Data\TriggerPolicy;
use App\Scripts\Dtos\ParsedHandler;
use App\Scripts\Exceptions\ScriptSyntaxError;

final readonly class ScriptCompiler
{
    public function __construct(
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ScriptDispatch $dispatch,
    ) {}

    /**
     * @param  list<ParsedHandler>  $handlers
     */
    public function compile(ScriptSource $source, array $handlers): CompiledScript
    {
        $graph = new ScriptGraph();
        $handlerEntries = [];

        foreach ($handlers as $handler) {
            if ($handler->input !== null) {
                $handlerEntries[$handler->trigger->token] = $this->typedHandler($graph, $handler, $handler->input);

                continue;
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
            );

            $entry = $context->compileBlock($handler->statements);

            $handlerEntries[$trigger->token] = new ScriptHandler(
                $entry,
                $policy,
                $handler->source,
            );
        }

        return $graph->compiled($handlerEntries, $source->digest());
    }

    /** @param class-string $input */
    private function typedHandler(ScriptGraph $graph, ParsedHandler $handler, string $input): ScriptHandler
    {
        if (count($handler->statements) > ScriptMomentExecution::DISPATCH_LIMIT) {
            throw ScriptSyntaxError::at(DiagnosticCode::ExecutionBudget, $handler->source, 'Too many dispatches.');
        }

        $policy = new TriggerPolicy('delegate', 'delegate', 'delegate');
        $graph->addTerminal($policy->fallthrough);
        $graph->remember('trigger:'.$handler->trigger->token, $input);
        $next = $policy->fallthrough;

        foreach (array_reverse($handler->statements) as $statement) {
            $dispatch = $statement->operand;

            if (! $dispatch instanceof DispatchOperand) {
                throw ScriptSyntaxError::at(
                    DiagnosticCode::InvalidForm,
                    $statement->source,
                    'Expected DISPATCH in a typed handler.',
                );
            }

            $this->dispatch->validate($dispatch, $input, $statement->operandSource);
            $instruction = new Instruction(
                $statement->keyword->token, $statement->source, $dispatch, ['passed' => $next],
            );
            $next = $graph->add($instruction, ['passed']);
        }

        return new ScriptHandler($next, $policy, $handler->source);
    }

}
