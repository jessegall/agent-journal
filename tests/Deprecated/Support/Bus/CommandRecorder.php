<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Bus;

use App\Bus\CommandAuthorizer;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandEnd;
use App\Deprecated\Bus\Contracts\RequestKey;
use App\Deprecated\Support\CommandRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\Reflector;
use Closure;
use Generator;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;
use Stringable;
use Tests\Deprecated\Support\Bus\Exceptions\RecordedReplyRefused;
use Tests\Deprecated\Support\Bus\RecordedCommand;

/**
 * The end of the bus in a test that records commands: it authorizes the target as the handler's hand-over does, so a
 * refused target still throws, records the command and gives back the reply arranged for its class, running no
 * handler.
 */
final class CommandRecorder implements CommandEnd
{
    /**
     * @var list<RecordedCommand>
     */
    private array $recorded = [];

    /**
     * @var array<class-string, mixed>
     */
    private array $replies = [];

    public function __construct(
        private readonly CommandAuthorizer $authorizer,
        private readonly CommandRegistry $registry,
        // The request key is scoped to each request, so the one of the request running now is read when it records.
        private readonly Container $container,
    ) {}

    public function finish(CommandCall $call, Closure $handler): mixed
    {
        $this->authorizer->authorized($call);
        $command = $call->command();
        $passedMiddleware = $call->passedMiddleware();
        $actor = $call->actorText();
        $requestKey = $this->container->make(RequestKey::class)->key();
        $this->recorded[] = new RecordedCommand(
            $command,
            $passedMiddleware,
            $actor,
            $requestKey,
        );

        if (array_key_exists($call->name(), $this->replies)) {
            return $this->replies[$call->name()];
        }

        // A handler that yields declares its result only in its command's doc type, so it is recorded with no reply.
        foreach ($this->returnTypeOf($call->name()) as $type) {
            if (! $type->isVoid() && ! $type->isNamedAs(Generator::class) && ! $type->accepts(null)) {
                throw RecordedReplyRefused::missing($call->name(), $type->text);
            }
        }

        return null;
    }

    /**
     * The reply each command of the class is given, which its handler could have returned: a record's identity, or its id, for a
     * handler that answers with a record, and a Stringable reply as a string for one that returns a string.
     *
     * @param  class-string  $command
     */
    public function reply(string $command, mixed $reply): void
    {
        $this->replies[$command] = $this->returnTypeOf($command)->map(
            fn (DeclaredType $type) => $this->replyOfType($command, $type, $reply),
        )->getOrElse($reply);
    }

    /**
     * @return list<RecordedCommand>
     */
    public function recorded(): array
    {
        return $this->recorded;
    }

    /**
     * @return Option<DeclaredType>
     */
    private function returnTypeOf(string $command): Option
    {
        return Reflector::find($this->registry->handlerOf($command))
            ->flatMap(fn (Reflector $handler) => $handler->method('handle')->returnType());
    }

    private function replyOfType(string $command, DeclaredType $type, mixed $reply): mixed
    {
        if ($type->isVoid()) {
            throw RecordedReplyRefused::forVoid($command);
        }

        // A handler that yields its answer declares its result only in its command's doc type, which PHPStan checks.
        if ($type->isNamedAs(Generator::class)) {
            return $reply;
        }

        $returnsRecord = $type->isNamed() && Reflector::extendsType($type->name(), Model::class);
        $isIdentityOrId = $reply instanceof RecordIdentity || is_string($reply) || $reply instanceof Stringable;

        if ($returnsRecord && $isIdentityOrId) {
            return self::identityOf($type->name(), $reply);
        }

        if ($reply instanceof Stringable && ! $type->accepts($reply) && $type->accepts((string) $reply)) {
            return (string) $reply;
        }

        if (! $type->accepts($reply)) {
            throw RecordedReplyRefused::ofAnotherType($command, $type->text, get_debug_type($reply));
        }

        return $reply;
    }

    /**
     * The identity a handler that answers with a record of the model leaves the bus as: the reply itself when it is
     * one, else the record of that model with the reply as its id.
     *
     * @param  class-string<Model>  $model
     */
    private static function identityOf(string $model, RecordIdentity|string|Stringable $reply): RecordIdentity
    {
        if ($reply instanceof RecordIdentity) {
            return $reply;
        }

        return RecordIdentity::read(new $model()->getMorphClass(), strtolower((string) $reply));
    }
}
