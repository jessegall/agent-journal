<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Authorization\CommandAuthorizer;
use App\Authorization\Exceptions\PolicyRefused;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\CommandBus as EngineCommandBus;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Reflection\Reflector;
use Illuminate\Auth\Access;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Support\ValidationMessages;
use PDOException;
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
     * @param  ToolRefusalReporter  $refusals
     * @return Response
     *
     * @throws JsonException when what the command gave back cannot be written as JSON
     */
    final public function handle(Request $request, CommandBus $commands, ToolRefusalReporter $refusals): Response
    {
        try {
            $command = $this->commandFor($request);

            $this->authorize($command);

            $output = $this->outputOf($this->dispatched($command, $commands));
        } catch (RecordMissing|ModelNotFoundException|AuthorizationException $failure) {
            return $this->missingResponseOf($failure, $refusals);
        } catch (DomainRefusal $refusal) {
            return $this->refusalOf($refusal, $refusals);
        } catch (ValidationException $failure) {
            $reason = ValidationMessages::from($failure);

            $refusals->report($this, $reason);

            return Response::error($reason);
        } catch (PDOException $failure) {
            return $this->metByAnotherResponse($failure, $refusals);
        }

        $receipt = ToolReceipt::ofCall($this, $request);

        return self::textResponseOf(match (true) {
            $output instanceof JournalResource => $receipt->fieldsOf($output),
            $output instanceof JournalData => $receipt->fieldsWithin($output),
            default => $output,
        });
    }

    /**
     * The one line for a change the database still refused after its last try, as others changed the same at once; it is
     * reported, and any other failure goes on.
     */
    private function metByAnotherResponse(PDOException $failure, ToolRefusalReporter $refusals): Response
    {
        if (! in_array((string) $failure->getCode(), EngineCommandBus::MET_CODES, true)) {
            throw $failure;
        }

        report($failure);

        $reason = __('core.mcp.met_by_another');

        $refusals->report($this, $reason);

        return Response::error($reason);
    }

    /**
     * What the command gives; a refused one is cancelled before its refusal is told.
     */
    private function dispatched(Command $command, CommandBus $commands): mixed
    {
        try {
            return $commands->dispatch($command);
        } catch (DomainRefusal|ValidationException $refusal) {
            $this->withdraw($command);

            throw $refusal;
        }
    }

    /**
     * Gives back what building the command took, once the command is refused.
     */
    protected function withdraw(Command $command): void {}

    /**
     * What a tool answers about a record that is gone or that the actor may not use. A tool with a policy says the same for
     * both, unless that policy gives a reason.
     */
    private function missingResponseOf(Throwable $failure, ToolRefusalReporter $refusals): Response
    {
        foreach (self::reasonIn($failure) as $reason) {
            return $this->refusalOf(PolicyRefused::because($reason), $refusals);
        }

        if (Reflector::of($this)->hasAttribute(Policy::class)) {
            return Response::error(__('core.policy.unavailable'));
        }

        return $this->refusalOf(self::inWords($failure), $refusals);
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
    private function refusalOf(Throwable $failure, ToolRefusalReporter $refusals): Response
    {
        if (! $failure instanceof DomainRefusal) {
            throw $failure;
        }

        $refusals->report($this, $failure->getMessage());

        return Response::error($failure->messageForAgent());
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

    /**
     * The arguments with each record or actor id resolved as the command takes it.
     *
     * @return array<string, mixed>
     */
    public function argumentsForKeptCall(Request $request): array
    {
        $types = Container::getInstance()->make(RecordTypeRegistry::class);
        $input = new ToolCommandInput($request, $types);

        return $input->resolvedArguments($this->command);
    }
}
