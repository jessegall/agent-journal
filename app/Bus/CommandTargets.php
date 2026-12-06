<?php

declare(strict_types=1);

namespace App\Bus;

use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Exceptions\ActorNotAllowed;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\RecordCommand;
use App\Support\CommandRegistry;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * Authorizes a declared command on its target inside the command's transaction, and hands that same target to its
 * handler. A target is resolved once per attempt, so a retried attempt resolves and authorizes again, and a command a
 * middleware replaced after it was authorized is authorized again before its handler.
 */
#[Scoped]
final class CommandTargets
{
    /**
     * The targets handed to handlers running now, innermost last.
     *
     * @var list<array{Command<mixed>, object|string}>
     */
    private array $handedOver = [];

    public function __construct(
        private readonly CommandRegistry $registry,
        private readonly CurrentAuthorizer $authorizer,
        private readonly CreationAccesses $creationAccesses,
    ) {}

    /**
     * The call authorized once on its one target: a record command's locked record, otherwise its policy's model
     * class. A trusted command, which declares no Authorize, passes as it is.
     *
     * @throws ActorNotAllowed
     */
    public function authorized(CommandCall $call): CommandCall
    {
        $authorize = $this->registry->authorizeOf($call->name());

        if ($authorize === null) {
            return $call;
        }

        $command = $call->command();
        $target = $this->authorizationTarget($command, $authorize);

        if (! $this->creationAccesses->admitsPastProfile($call->name(), $authorize)) {
            $this->authorizer->authorize($authorize->policy, $target, $authorize->access);
        }

        return $call->authorizedOn($target);
    }

    /**
     * Runs the handler step with the call's authorized target held for its handler.
     *
     * @param  Closure(Command<mixed>): mixed  $next
     *
     * @throws ActorNotAllowed
     */
    public function authorize(CommandCall $call, Closure $next): mixed
    {
        $authorized = $this->authorizedCall($call);
        // A class target was authorized on the class alone; the handler takes only its command.
        $objects = array_filter($authorized->authorizedTarget(), is_object(...));
        $targets = array_values($objects);

        foreach ($targets as $target) {
            $this->handedOver[] = [
                $authorized->command(),
                $target,
            ];
        }

        try {
            return $next($authorized->command());
        } finally {
            if ($targets !== []) {
                array_pop($this->handedOver);
            }
        }
    }

    /**
     * The target held for the command's handler; none for an undeclared command.
     *
     * @param  Command<mixed>  $command
     * @return list<object|string>
     */
    public function targetFor(Command $command): array
    {
        $held = $this->handedOver[array_key_last($this->handedOver) ?? -1] ?? null;

        if ($held !== null && $held[0] === $command) {
            return [$held[1]];
        }

        return [];
    }

    private function authorizedCall(CommandCall $call): CommandCall
    {
        if ($call->authorizedTarget() !== []) {
            return $call;
        }

        return $this->authorized($call);
    }

    /**
     * @param  Command<mixed>  $command
     * @return object|class-string
     */
    private function authorizationTarget(Command $command, Authorize $authorize): object|string
    {
        if ($command instanceof RecordCommand) {
            return $command->target();
        }

        return $authorize->policy::model();
    }
}
