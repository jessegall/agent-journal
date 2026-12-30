<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Contracts\Confirmable;
use App\Mcp\CommandTool;
use App\Mcp\Dto\KeptCall;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Support\ValidationMessages;

/**
 * Asks what a tool wants confirmed before it acts, and keeps the call for journal_confirm.
 */
final readonly class ConfirmationQuestions
{
    public function __construct(private KeptCallCache $calls) {}

    /**
     * The answer that stands in place of the call: the question of the tool, or why it could not be asked; none for a call
     * that goes on at once.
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

        try {
            $question = $tool->questionFor(new Request($arguments));

            return $question->map(fn (string $asked): Response => $this->responseWithQuestion($tool, $arguments, $asked));
        } catch (DomainRefusal $refusal) {
            return new Some(Response::error($refusal->messageForAgent()));
        } catch (ValidationException $failure) {
            return new Some(Response::error(ValidationMessages::from($failure)));
        } catch (ModelNotFoundException|AuthorizationException) {
            return new Some(Response::error(__('core.policy.unavailable')));
        }
    }

    /**
     * The question and the call whose record ids are resolved as the command takes them.
     *
     * @param  array<string, mixed>  $arguments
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

        return Response::text(json_encode($asked, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
