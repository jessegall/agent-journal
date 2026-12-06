<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\RecordPolicy;
use App\Access\Exceptions\GrantNotRegistered;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\CommandDeclarationSet;
use App\Bus\CommandTarget;
use App\Bus\Contracts\Pipe;
use App\Bus\DeclaredCommand;
use App\Bus\Exceptions\CommandDeclarationInvalid;
use App\Bus\Support\Bootstrap\SharedBindingCheck;
use App\Bus\Support\Exceptions\CommandAuthorizationInvalid;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use Illuminate\Auth\Access\Response;
use PhpOption\Option;

/**
 * Checks every command's handler: a final class built fresh beside its command, whose public handle takes
 * the command, and the record too for record work, and returns what the grammar allows; and checks that each
 * application command's grant fits its policy.
 */
final readonly class CheckCommandHandler implements Pipe
{
    public function __construct(private PolicyCatalogue $policies, private ReflectorFactory $reflectors) {}

    public function handle(CommandDeclarationSet $declarations): CommandDeclarationSet
    {
        foreach ($declarations->commands as $declared) {
            $this->check($declarations, $declared);
        }

        return $declarations;
    }

    private function check(CommandDeclarationSet $declarations, DeclaredCommand $declared): void
    {
        $command = $declared->command;
        $handler = $declared->handler;

        $declaration = $this->reflectors->make($handler);

        if (! $declaration->isFinal() || ! $declaration->isInstantiable()) {
            throw CommandDeclarationInvalid::for($handler, 'a handler is a final class that can be built');
        }

        SharedBindingCheck::check(
            $handler,
            static fn (string $problem) => CommandDeclarationInvalid::for($handler, $problem),
        );

        if (! $declaration->hasPublicInstanceMethod('handle')) {
            throw CommandDeclarationInvalid::for($handler, 'it needs a public, non-static handle method');
        }

        $handle = $declaration->method('handle');

        $authorize = $declared->authorize;

        if ($authorize === null && ! self::takesOnly($handle, $command)) {
            throw CommandDeclarationInvalid::for(
                $handler,
                "handle takes exactly one required parameter, typed {$command}",
            );
        }

        if ($authorize !== null) {
            $this->checkAuthorization($command, $authorize, $handler, $handle);
        }

        $problem = $declarations->grammarFor($declared->owner)->problemWithResult($handle);

        if ($problem !== null) {
            throw CommandDeclarationInvalid::for($handler, "its result {$problem}");
        }
    }

    /**
     * The command, its policy and its handler must fit together: the pair is registered, a record policy goes with a
     * command that implements a target of the policy's model, and the handler takes the command, with the record too
     * for record work.
     *
     * @param  class-string  $command
     * @param  class-string  $handler
     *
     * @throws CommandAuthorizationInvalid
     */
    private function checkAuthorization(
        string $command,
        Authorize $authorize,
        string $handler,
        ReflectedMethod $handle,
    ): void {
        $policy = $authorize->policy;

        try {
            $this->policies->assertSupported($policy, $authorize->access);
        } catch (GrantNotRegistered $unsupported) {
            throw CommandAuthorizationInvalid::grantUnsupported($command, $unsupported);
        }

        $declaredPolicy = $this->reflectors->make($policy);

        $isRecordPolicy = $declaredPolicy->implements(RecordPolicy::class)
            && $declaredPolicy->name()::requiresRecord($authorize->access);

        $model = $policy::model();
        $isTargeted = $this->targetsModel($command, $model);

        if ($isRecordPolicy && ! $isTargeted) {
            throw CommandAuthorizationInvalid::recordPolicyWithoutRecord($command, $policy);
        }

        if (! $isRecordPolicy) {
            if (! self::takesOnly($handle, $command)) {
                throw CommandAuthorizationInvalid::handlerShape($command, $handler, 'the command alone');
            }

            return;
        }

        self::assertPermits($command, $policy, $model);

        $takesBoth = $handle->requiredParameterCount() === 2
            && self::takesAt($handle, 0, $command)
            && self::takesAt($handle, 1, $model);

        if (! $takesBoth) {
            throw CommandAuthorizationInvalid::handlerShape($command, $handler, "the command and {$model}");
        }
    }

    /**
     * Whether the command implements a target whose model is the one the policy guards.
     *
     * @param  class-string  $command
     * @param  class-string  $model
     */
    private function targetsModel(string $command, string $model): bool
    {
        foreach ($this->reflectors->make($command)->interfaces() as $interface) {
            $isTarget = Reflector::extendsType($interface->name(), CommandTarget::class);

            if ($isTarget && $interface->constantValue('MODEL')->getOrElse('') === $model) {
                return true;
            }
        }

        return false;
    }

    /**
     * A record policy decides through a public permits(Actor, its model, AccessType): Response.
     *
     * @param  class-string  $command
     * @param  class-string  $policy
     * @param  class-string  $model
     *
     * @throws CommandAuthorizationInvalid
     */
    private static function assertPermits(string $command, string $policy, string $model): void
    {
        $declaration = Reflector::of($policy);

        if (! $declaration->hasPublicInstanceMethod('permits')) {
            throw CommandAuthorizationInvalid::permitsMissing($command, $policy, $model);
        }

        $permits = $declaration->method('permits');

        $types = array_map(
            fn (ReflectedParameter $parameter) => self::textOf($parameter->type()),
            $permits->parameters(),
        );

        $fits = $types === [
            Actor::class,
            $model,
            AccessType::class,
        ]
            && self::textOf($permits->returnType()) === Response::class;

        if (! $fits) {
            throw CommandAuthorizationInvalid::permitsMissing($command, $policy, $model);
        }
    }

    /**
     * Whether the method's parameter at this position is declared as exactly this one named type.
     */
    private static function takesAt(ReflectedMethod $handle, int $position, string $type): bool
    {
        $parameters = $handle->parameters();

        return isset($parameters[$position]) && $parameters[$position]->type()
            ->filter(fn (DeclaredType $declared) => $declared->isNamedAs($type))
            ->isDefined();
    }

    private static function takesOnly(ReflectedMethod $handle, string $command): bool
    {
        return $handle->requiredParameterCount() === 1 && self::takesAt($handle, 0, $command);
    }

    /**
     * A declared type as PHP writes it; empty when none is declared.
     *
     * @param  Option<DeclaredType>  $type
     */
    private static function textOf(Option $type): string
    {
        return $type->map(fn (DeclaredType $declared) => $declared->text)->getOrElse('');
    }
}
