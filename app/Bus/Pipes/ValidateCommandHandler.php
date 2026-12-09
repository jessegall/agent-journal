<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Exceptions\GrantNotRegistered;
use App\Actors\Contracts\Actor;
use App\Bus\Attributes\Authorize;
use App\Bus\CommandDeclarationSet;
use App\Bus\Contracts\Pipe;
use App\Bus\DeclaredCommand;
use App\Bus\Exceptions\CommandDeclarationInvalid;
use App\Bus\Support\Bootstrap\SharedBindingValidator;
use App\Bus\Support\Exceptions\CommandAuthorizationInvalid;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\PolicyRecordReader;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Auth\Access\Response;
use PhpOption\Option;

/**
 * Checks every command's handler: a final class built fresh beside its command, whose public handle takes only
 * the command and returns what the grammar allows, and which reads the one record a record policy decides on; and checks that each
 * application command's grant fits its policy.
 */
final readonly class ValidateCommandHandler implements Pipe
{
    public function __construct(private PolicyCatalogue $policies, private ReflectorFactory $reflectors) {}

    public function handle(CommandDeclarationSet $declarations): CommandDeclarationSet
    {
        foreach ($declarations->commands as $declared) {
            $this->validate($declarations, $declared);
        }

        return $declarations;
    }

    private function validate(CommandDeclarationSet $declarations, DeclaredCommand $declared): void
    {
        $command = $declared->command;
        $handler = $declared->handler;

        $declaration = $this->reflectors->make($handler);

        if ($this->hasInvalidHandlerClass($declaration)) {
            throw CommandDeclarationInvalid::for($handler, 'a handler is a final class that can be built');
        }

        SharedBindingValidator::validate(
            $handler,
            static fn (string $problem) => CommandDeclarationInvalid::for($handler, $problem),
        );

        if ($this->isFactory($declaration)) {
            if ($this->factoryRequiresArguments($declaration)) {
                throw CommandDeclarationInvalid::for($handler, 'a handler factory takes no required arguments');
            }

            return;
        }

        $handle = $this->validateHandler($command, $handler, $declared->authorize);
        $problem = $declarations->grammarFor($declared->owner)->problemWithResult($handle);

        if ($problem !== null) {
            throw CommandDeclarationInvalid::for($handler, "its result {$problem}");
        }
    }

    /**
     * @param  Reflector<object>  $declaration
     */
    private function isFactory(Reflector $declaration): bool
    {
        return ! $declaration->hasPublicInstanceMethod('handle') && $declaration->hasPublicInstanceMethod('__invoke');
    }

    /**
     * @param  Reflector<object>  $declaration
     */
    private function factoryRequiresArguments(Reflector $declaration): bool
    {
        return $declaration->method('__invoke')->requiredParameterCount() !== 0;
    }

    /**
     * @param  class-string  $command
     * @param  class-string  $handler
     */
    public function validateHandler(string $command, string $handler, Authorize|null $authorize = null): ReflectedMethod
    {
        $handle = $this->checkedHandleOf($command, $handler);

        if ($authorize !== null) {
            $this->validateAuthorization($command, $authorize, $handler);
        }

        return $handle;
    }

    /**
     * @param  class-string  $command
     * @param  class-string  $handler
     */
    private function checkedHandleOf(string $command, string $handler): ReflectedMethod
    {
        $declaration = $this->reflectors->make($handler);

        if (! $declaration->hasPublicInstanceMethod('handle')) {
            throw CommandDeclarationInvalid::for($handler, 'it needs a public, non-static handle method');
        }

        $handle = $declaration->method('handle');

        if (! self::takesOnly($handle, $command)) {
            throw CommandDeclarationInvalid::for(
                $handler,
                "handle takes exactly one required parameter, typed {$command}",
            );
        }

        return $handle;
    }

    /**
     * The command, its policy and its handler must fit together: the pair is registered, and a record policy goes with a
     * handler that reads one record of the policy's model.
     *
     * @param  class-string  $command
     * @param  class-string  $handler
     *
     * @throws CommandAuthorizationInvalid
     */
    private function validateAuthorization(
        string $command,
        Authorize $authorize,
        string $handler,
    ): void {
        $policy = $authorize->policy;

        try {
            $this->policies->assertSupported($policy, $authorize->access);
        } catch (GrantNotRegistered $unsupported) {
            throw CommandAuthorizationInvalid::grantUnsupported($command, $unsupported);
        }

        $ability = $authorize->access->ability();
        $declaration = $this->reflectors->make($policy);

        $decidesOnRecord = $declaration->hasPublicInstanceMethod($ability)
            && $declaration->method($ability)->requiredParameterCount() > 1;

        if (! $decidesOnRecord) {
            return;
        }

        if ($authorize->argument !== null) {
            self::assertDecidesOnArgument($command, $policy, $authorize->argument, $declaration->method($ability));

            return;
        }

        $model = $policy::model();

        $readsRecord = ResolverFactory::recordReaderOf($handler, $model)->isDefined();

        $hasNoRecordToDecide = ! $readsRecord && ! PolicyRecordReader::canRead($command, $model);

        if ($hasNoRecordToDecide) {
            throw CommandAuthorizationInvalid::recordPolicyWithoutRecord($command, $policy);
        }

        self::assertDecidesOnRecord($command, $policy, $model, $declaration->method($ability));
    }

    /**
     * A policy method that decides on a record takes the caller and its model, and answers a Laravel response.
     *
     * @param  class-string  $command
     * @param  class-string  $policy
     * @param  class-string  $model
     *
     * @throws CommandAuthorizationInvalid
     */
    private static function assertDecidesOnRecord(
        string $command,
        string $policy,
        string $model,
        ReflectedMethod $method,
    ): void {
        $types = array_map(
            fn (ReflectedParameter $parameter) => self::textOf($parameter->type()),
            $method->parameters(),
        );

        $fits = $types === [
            Actor::class,
            $model,
        ] && self::textOf($method->returnType()) === Response::class;

        if (! $fits) {
            throw CommandAuthorizationInvalid::recordMethodInvalid($command, $policy, $model);
        }
    }

    /**
     * A policy method that decides on a command's value takes the caller and that property's type, and answers a
     * Laravel response.
     *
     * @param  class-string  $command
     * @param  class-string  $policy
     *
     * @throws CommandAuthorizationInvalid
     */
    private static function assertDecidesOnArgument(
        string $command,
        string $policy,
        string $argument,
        ReflectedMethod $method,
    ): void {
        $property = Reflector::of($command)->property($argument);

        $types = array_map(
            fn (ReflectedParameter $parameter) => self::textOf($parameter->type()),
            $method->parameters(),
        );

        $fits = $types === [
            Actor::class,
            self::textOf($property->type()),
        ]
            && self::textOf($method->returnType()) === Response::class;

        if (! $fits) {
            throw CommandAuthorizationInvalid::recordMethodInvalid($command, $policy, $argument);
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

    /**
     * @param  \App\Support\Reflection\Reflector<*>  $declaration
     */
    private function hasInvalidHandlerClass(Reflector $declaration): bool
    {
        return ! $declaration->isFinal() || ! $declaration->isInstantiable();
    }
}
