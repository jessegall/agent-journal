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
 * Authorizes a declared command on its subject inside the command's transaction, and hands that same subject to its
 * handler. A subject is resolved once per attempt, so a retried attempt resolves and authorizes again, and a command a
 * middleware replaced after it was authorized is authorized again before its handler.
 */
#[Scoped]
final class CommandSubjects
{
    /**
     * The subjects handed to handlers running now, innermost last.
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
     * The call authorized once on its one subject: a record command's locked record, otherwise its policy's model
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
        $subject = $this->authorizationSubject($command, $authorize);

        if (! $this->creationAccesses->admitsPastProfile($call->name(), $authorize)) {
            $this->authorizer->authorize($authorize->policy, $subject, $authorize->access);
        }

        return $call->authorizedOn($subject);
    }

    /**
     * Runs the handler step with the call's authorized subject held for its handler.
     *
     * @param  Closure(Command<mixed>): mixed  $next
     *
     * @throws ActorNotAllowed
     */
    public function authorize(CommandCall $call, Closure $next): mixed
    {
        $authorized = $this->authorizedCall($call);
        // A class subject was authorized on the class alone; the handler takes only its command.
        $objects = array_filter($authorized->authorizedSubject(), is_object(...));
        $subjects = array_values($objects);

        foreach ($subjects as $subject) {
            $this->handedOver[] = [
                $authorized->command(),
                $subject,
            ];
        }

        try {
            return $next($authorized->command());
        } finally {
            if ($subjects !== []) {
                array_pop($this->handedOver);
            }
        }
    }

    /**
     * The subject held for the command's handler; none for an undeclared command.
     *
     * @param  Command<mixed>  $command
     * @return list<object|string>
     */
    public function subjectFor(Command $command): array
    {
        $held = $this->handedOver[array_key_last($this->handedOver) ?? -1] ?? null;

        if ($held !== null && $held[0] === $command) {
            return [$held[1]];
        }

        return [];
    }

    private function authorizedCall(CommandCall $call): CommandCall
    {
        if ($call->authorizedSubject() !== []) {
            return $call;
        }

        return $this->authorized($call);
    }

    /**
     * @param  Command<mixed>  $command
     * @return object|class-string
     */
    private function authorizationSubject(Command $command, Authorize $authorize): object|string
    {
        if ($command instanceof RecordCommand) {
            return $command->subject();
        }

        return $authorize->policy::model();
    }
}
