<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Mcp\Contracts\Confirmable;
use App\Mcp\Dto\KeptCall;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Asks what a tool wants confirmed before it acts, and keeps the call for journal_confirm.
 */
final readonly class ConfirmationQuestions
{
    public function __construct(private KeptCallCache $calls) {}

    /**
     * The answer that stands in place of the call, with the question of the tool; none for a call that goes on at once.
     *
     * @param  Tool  $tool
     * @param  array<string, mixed>  $arguments
     * @return Option<Response>
     */
    public function responseBefore(Tool $tool, array $arguments): Option
    {
        if (! $tool instanceof Confirmable) {
            return new None();
        }

        $question = $tool->questionFor(new Request($arguments));

        return $question->map(fn (string $asked): Response => $this->responseWithQuestion($tool, $arguments, $asked));
    }

    /**
     * The question and the call whose record ids are resolved as the command takes them.
     *
     * @param  Tool  $tool
     * @param  array<string, mixed>  $arguments
     * @param  string  $question
     * @return Response
     */
    private function responseWithQuestion(Tool $tool, array $arguments, string $question): Response
    {
        if ($tool instanceof CommandTool) {
            $arguments = $tool->argumentsForKeptCall(new Request($arguments));
        }

        return $this->asked($question, new KeptCall($tool->name(), $arguments));
    }

    /**
     * The question with the id that goes on with the call.
     */
    private function asked(string $question, KeptCall $call): Response
    {
        $asked = [
            'question' => $question,
            'confirm' => $this->calls->keep($call),
            'goOn' => __('core.mcp.confirmation.go_on'),
        ];

        return Response::text(
            json_encode($asked, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }
}
