<?php

declare(strict_types=1);

namespace App\Bus;

use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\Contracts\Actor;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Support\CommandRegistry;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\PolicyRecordReader;
use App\Support\Resolver\ResolverFactory;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Authorizes a declared command inside its transaction through Laravel's Gate, for the command's actor: on its
 * policy's model class, or, when the policy decides the access on a record, on the one record of that model its
 * handler reads, just before the handler runs. A retried attempt is authorized again.
 */
#[Scoped]
final readonly class CommandAuthorizer
{
    public function __construct(
        private CommandRegistry $registry,
        private Gate $gate,
        private CreationAccessValidator $creationAccesses,
    ) {}

    /**
     * The call authorized on its policy's model class; a record policy waits for the handler's record, and a trusted
     * command, which declares no Authorize, passes as it is.
     *
     * @throws ActorNotAllowed
     */
    public function authorized(CommandCall $call): CommandCall
    {
        $authorize = $this->registry->authorizeOf($call->name());

        if ($authorize === null) {
            return $call;
        }

        $model = $authorize->policy::model();

        if ($this->canAuthorizeWithoutRecord($authorize, $call)) {
            $command = $call->command();
            $arguments = self::argumentsOf($command, $authorize);
            $decision = $this->decisionOn($command->actor(), $authorize, $model, ...$arguments);
            self::enforce($decision, $authorize);
        }

        return $call->authorizedOn($model);
    }

    /**
     * Runs the handler step, authorizing a call a middleware replaced after it was authorized.
     *
     * @param  Closure(Command<mixed>): mixed  $next
     *
     * @throws ActorNotAllowed
     */
    public function authorize(CommandCall $call, Closure $next): mixed
    {
        return $next($this->authorizedOnce($call)->command());
    }

    /**
     * The call authorized, as it came when a middleware already authorized it.
     */
    private function authorizedOnce(CommandCall $call): CommandCall
    {
        if ($this->hasAuthorizedTarget($call)) {
            return $call;
        }

        return $this->authorized($call);
    }

    /**
     * Asks a record policy on the one record of its model the handler reads; a command of any other policy is done.
     *
     * @param  Command<mixed>  $command
     * @param  class-string  $handler
     * @param  array<string, Resolver<mixed>>  $readers
     *
     * @throws ActorNotAllowed
     */
    public function authorizeRecord(Command $command, string $handler, array $readers): void
    {
        $authorize = $this->registry->authorizeOf($command::class);

        if ($this->needsNoRecordAuthorization($authorize, $command)) {
            return;
        }

        $model = $authorize->policy::model();

        $record = ResolverFactory::recordReaderOf($handler, $model)
            ->map(static fn (string $reader) => $readers[$reader]->resolve())
            ->getOrCall(static fn () => PolicyRecordReader::recordOf($command, $model));

        $decision = $this->decisionOn($command->actor(), $authorize, $record);
        self::enforce($decision, $authorize);
    }

    /**
     * The Gate's answer on whether the actor may take the declared access on the subject.
     *
     * @param  object|class-string  $subject
     */
    private function decisionOn(
        Actor $actor,
        Authorize $authorize,
        object|string $subject,
        mixed ...$arguments,
    ): Response {
        $ability = $authorize->access->ability();

        return $this->gate->forUser($actor)->inspect($ability, [$subject, ...$arguments]);
    }

    /**
     * Enforces the decision: a refusal becomes the journal's refusal of that access on the policy's model.
     *
     * @throws ActorNotAllowed
     */
    private static function enforce(Response $decision, Authorize $authorize): void
    {
        try {
            $decision->authorize();
        } catch (AuthorizationException $denial) {
            $model = class_basename($authorize->policy::model());

            throw ActorNotAllowed::fromDenial($denial, $authorize->access, $model);
        }
    }

    /**
     * The command's value the policy method decides on after the caller, when the declaration names one.
     *
     * @param  Command<mixed>  $command
     * @return list<mixed>
     */
    private static function argumentsOf(Command $command, Authorize $authorize): array
    {
        $argument = $authorize->argument;

        if ($argument === null) {
            return [];
        }

        return [$command->{$argument}];
    }

    /**
     * Whether the policy decides the access on a record: it has a method for the access that takes the record, and
     * the declaration names no argument of the command.
     */
    private static function needsRecord(Authorize $authorize): bool
    {
        if ($authorize->argument !== null) {
            return false;
        }

        $ability = $authorize->access->ability();
        $policy = Reflector::of($authorize->policy);

        return $policy->hasMethod($ability) && $policy->method($ability)->requiredParameterCount() > 1;
    }

    /**
     * @param  class-string<Command<mixed>>  $command
     */
    private function isChecked(string $command, Authorize $authorize): bool
    {
        return ! $this->creationAccesses->admitsPastProfile($command, $authorize);
    }

    private function hasAuthorizedTarget(CommandCall $call): bool
    {
        return $call->authorizedTarget() !== [];
    }

    private function canAuthorizeWithoutRecord(
        Authorize $authorize,
        CommandCall $call,
    ): bool {
        return ! self::needsRecord($authorize) && $this->isChecked($call->name(), $authorize);
    }

    /**
     * @param  Command<mixed>  $command
     *
     * @phpstan-assert-if-false !=null $authorize
     */
    private function needsNoRecordAuthorization(
        Authorize|null $authorize,
        Command $command,
    ): bool {
        return $authorize === null || ! self::needsRecord($authorize) || ! $this->isChecked($command::class, $authorize);
    }
}
