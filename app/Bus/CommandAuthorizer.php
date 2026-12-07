<?php

declare(strict_types=1);

namespace App\Bus;

use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Contracts\RecordPolicy;
use App\Access\Exceptions\ActorNotAllowed;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Support\CommandRegistry;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\ResolverFactory;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * Authorizes a declared command inside its transaction: on its policy's model class, or, for a record policy, on the
 * one record of that model its handler reads, just before the handler runs. A retried attempt is authorized again.
 */
#[Scoped]
final readonly class CommandAuthorizer
{
    public function __construct(
        private CommandRegistry $registry,
        private CurrentAuthorizer $authorizer,
        private CreationAccessCheck $creationAccesses,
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

        if (! self::needsRecord($authorize) && $this->isChecked($call->name(), $authorize)) {
            $this->authorizer->authorize($authorize->policy, $model, $authorize->access);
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
        if ($call->authorizedTarget() !== []) {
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

        if ($authorize === null || ! self::needsRecord($authorize) || ! $this->isChecked($command::class, $authorize)) {
            return;
        }

        $reader = ResolverFactory::recordReaderOf($handler, $authorize->policy::model())->get();
        $record = $readers[$reader]->resolve();

        $this->authorizer->authorize($authorize->policy, $record, $authorize->access);
    }

    private static function needsRecord(Authorize $authorize): bool
    {
        $policy = $authorize->policy;

        return Reflector::extendsType($policy, RecordPolicy::class) && $policy::requiresRecord($authorize->access);
    }

    /**
     * @param  class-string<Command<mixed>>  $command
     */
    private function isChecked(string $command, Authorize $authorize): bool
    {
        return ! $this->creationAccesses->admitsPastProfile($command, $authorize);
    }
}
