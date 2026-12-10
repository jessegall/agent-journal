<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\CommandDeclarationSet;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\DeclaredCommand;
use App\Deprecated\Bus\Exceptions\CommandDeclarationInvalid;
use App\Deprecated\Bus\Support\Bootstrap\SharedBindingValidator;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use PhpOption\Option;

/**
 * Checks every command's handler: a final class built fresh beside its command, whose public handle takes only
 * the command and returns what the grammar allows.
 *
 * @deprecated
 */
final readonly class ValidateCommandHandler implements Pipe
{
    public function __construct(private ReflectorFactory $reflectors) {}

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

        $handle = $this->validateHandler($command, $handler);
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
    public function validateHandler(string $command, string $handler): ReflectedMethod
    {
        return $this->checkedHandleOf($command, $handler);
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
