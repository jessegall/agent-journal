<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Authorization\CommandAuthorizer;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\PasswordRequired;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Bus\Exceptions\PasswordOnlyByUser;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Reflection\Reflector;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Container;
use Illuminate\Validation\ValidationException;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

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
     * Runs the tool's command and answers with what it gave back.
     *
     * @param  Request  $request
     * @param  CommandBus  $commands
     * @return Response
     *
     * @throws JsonException when what the command gave back cannot be written as JSON
     */
    final public function handle(Request $request, CommandBus $commands): Response
    {
        $command = $this->commandFor($request);

        self::assertNeedsNoPassword($command);

        try {
            $this->authorize($command);
        } catch (AuthorizationException $refused) {
            foreach ($this->reasonAgainst($command) as $reason) {
                throw $reason;
            }

            throw $refused;
        }

        $output = $this->outputOf($this->dispatched($command, $commands));

        $receipt = ToolReceipt::ofCall($this, $request);

        return self::textResponseOf($this->withNote(match (true) {
            $output instanceof JournalResource => $receipt->fieldsOf($output),
            $output instanceof JournalData => $receipt->fieldsWithin($output),
            default => $output,
        }, $output));
    }

    /**
     * Adds the note the tool gives about what the command gave back as the note key first of a record's answer. A
     * sentence answer gets none.
     */
    private function withNote(mixed $answer, mixed $output): mixed
    {
        if (! is_array($answer)) {
            return $answer;
        }

        return $this->noteOf($output)->map(static fn (string $note): array => [
            'note' => $note,
            ...$answer,
        ])
            ->getOrElse($answer);
    }

    /**
     * The note the tool adds to its answer about what the command gave back; none by default.
     *
     * @param  mixed  $output  what the command gave back
     * @return Option<string>
     */
    protected function noteOf(mixed $output): Option
    {
        return new None();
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
     * Refuses a command that a user confirms with their password.
     */
    private static function assertNeedsNoPassword(Command $command): void
    {
        if (Reflector::of($command)->hasAttribute(PasswordRequired::class)) {
            throw PasswordOnlyByUser::refused();
        }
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
     * What the agent is told in place of the policy's refusal of the command; none by default.
     *
     * @param  Command  $command
     * @return Option<DomainRefusal>
     */
    protected function reasonAgainst(Command $command): Option
    {
        return new None();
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
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function argumentsForKeptCall(Request $request): array
    {
        $types = Container::getInstance()->make(RecordTypeRegistry::class);

        return new ToolCommandInput($request, $types)->resolvedArguments($this->command);
    }
}
