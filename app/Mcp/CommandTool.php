<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Authorization\CommandAuthorizer;
use App\Authorization\Exceptions\PolicyRefused;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Reflection\Reflector;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\Events\ToolRefused;
use Illuminate\Auth\Access;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Support\ValidationMessages;
use Throwable;

/**
 * An MCP tool that runs one command as the current actor and answers with what is new to the agent. A tool names itself
 * <subject>_<verb> and names its command, which is filled from the tool's arguments.
 */
abstract class CommandTool extends JournalTool
{
    /**
     * The command a call of the tool runs.
     *
     * @var class-string<Command>
     */
    abstract protected string $command { get; }

    /**
     * Runs the tool's command and answers with what it gave back, or with why it was refused, which it also raises for
     * the run that called it.
     *
     * @param  Request  $request
     * @param  CommandBus  $commands
     * @param  CurrentRun  $run
     * @param  Dispatcher  $events
     * @return Response
     *
     * @throws JsonException when what the command gave back cannot be written as JSON
     */
    final public function handle(Request $request, CommandBus $commands, CurrentRun $run, Dispatcher $events): Response
    {
        try {
            $command = $this->commandFor($request);

            $this->authorize($command);

            $output = $this->outputOf($commands->dispatch($command));
        } catch (RecordMissing|ModelNotFoundException|AuthorizationException $failure) {
            return $this->missingResponseOf($failure, $run, $events);
        } catch (DomainRefusal $refusal) {
            return $this->refusalOf($refusal, $run, $events);
        } catch (ValidationException $failure) {
            $reason = ValidationMessages::from($failure);

            $this->raiseRefusal($reason, $run, $events);

            return Response::error($reason);
        }

        $receipt = ToolReceipt::ofCall($this, $request);

        return self::responseOf(match (true) {
            $output instanceof JournalResource => $receipt->fieldsOf($output),
            $output instanceof JournalData => $receipt->fieldsWithin($output),
            default => $output,
        });
    }

    /**
     * What a tool answers about a record that is gone or that the actor may not use. A tool with a policy says the same for
     * both, unless that policy gives a reason.
     */
    private function missingResponseOf(Throwable $failure, CurrentRun $run, Dispatcher $events): Response
    {
        foreach (self::reasonIn($failure) as $reason) {
            return $this->refusalOf(PolicyRefused::because($reason), $run, $events);
        }

        if (Reflector::of($this)->hasAttribute(Policy::class)) {
            return Response::error(__('core.policy.unavailable'));
        }

        return $this->refusalOf(self::inWords($failure), $run, $events);
    }

    /**
     * The reason a policy gave for its refusal; none for a refusal without one and for any other failure.
     *
     * @param  Throwable  $failure
     * @return Option<string>
     */
    private static function reasonIn(Throwable $failure): Option
    {
        if (! $failure instanceof AuthorizationException) {
            return None::create();
        }

        return Option::fromValue($failure->response())
            ->flatMap(static fn (Access\Response $response): Option => Option::fromValue($response->message()));
    }

    /**
     * The refusal that names the record a query did not find; any other failure as it is.
     */
    private static function inWords(Throwable $failure): Throwable
    {
        if (! $failure instanceof ModelNotFoundException) {
            return $failure;
        }

        return Option::fromValue($failure->getModel())->map(RecordMissing::of(...))->getOrElse($failure);
    }

    /**
     * Refuses the command unless every policy for it allows it.
     */
    private function authorize(Command $command): void
    {
        $app = Container::getInstance();
        $authorizer = $app->make(CommandAuthorizer::class);
        $actor = $app->make(CurrentActor::class)->actor();

        foreach ($this->policiesFor($command) as $policy) {
            $authorizer->authorize($command, $policy, $actor);
        }
    }

    /**
     * The answer to a refused call, raised for the run that called the tool; a failure that is no refusal goes on.
     */
    private function refusalOf(Throwable $failure, CurrentRun $run, Dispatcher $events): Response
    {
        if (! $failure instanceof DomainRefusal) {
            throw $failure;
        }

        $this->raiseRefusal($failure->getMessage(), $run, $events);

        return Response::error($failure->messageForAgent());
    }

    /**
     * Raises the refusal for the run that called the tool; none outside a run.
     */
    private function raiseRefusal(string $reason, CurrentRun $run, Dispatcher $events): void
    {
        foreach ($run->origin() as $origin) {
            $events->dispatch(new ToolRefused($this->name(), $origin, $this->keptReasonOf($reason)));
        }
    }

    /**
     * Why the call was refused, as it may be kept; a sensitive tool's own reason only reaches the agent that called it.
     */
    private function keptReasonOf(string $reason): string
    {
        if (SensitiveTool::isOn(static::class)) {
            return __('core.mcp.command_tool.refused');
        }

        return $reason;
    }

    /**
     * The response that gives a sentence as it is and anything else as JSON.
     *
     * @param  mixed  $output
     * @return Response
     *
     * @throws JsonException when the output cannot be written as JSON
     */
    private static function responseOf(mixed $output): Response
    {
        if (is_string($output)) {
            return Response::text($output);
        }

        $json = json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return Response::text($json);
    }

    /**
     * The policies that decide about the command: those the tool names, unless it takes another one for some calls.
     *
     * @param  Command  $command
     * @return iterable<Policy>
     */
    protected function policiesFor(Command $command): iterable
    {
        return Reflector::of($this)->attributes(Policy::class);
    }

    /**
     * What the tool answers with: what its command gave back, or that it is done when that is nothing, unless the tool
     * says more, or refuses the call after all. Of a record the agent only gets the receipt.
     */
    protected function outputOf(mixed $result): mixed
    {
        return $result ?? __('core.mcp.command_tool.done');
    }

    /**
     * The command filled from the tool's arguments; a tool that has to look something up for it builds it itself.
     */
    protected function commandFor(Request $request): Command
    {
        $types = Container::getInstance()->make(RecordTypeRegistry::class);

        return new CommandBuilder()->build($this->command, new ToolCommandInput($request, $types));
    }
}
