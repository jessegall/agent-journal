<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Properties\ReadWritePropertiesExtension;

/**
 * A command handler's #[Bind] resolver property is read when its command carries #[Authorize]: the journal reads the
 * record through it for the policy before handle runs, so handle may use the command's id without reading it again.
 */
final readonly class PolicyReadResolverExtension implements ReadWritePropertiesExtension
{
    public function __construct(private ReflectionProvider $reflections) {}

    public function isAlwaysRead(PropertyReflection $property, string $propertyName): bool
    {
        $handler = $property->getDeclaringClass();

        if (! $handler->implementsInterface(CommandHandler::class) || ! $handler->hasNativeProperty($propertyName)) {
            return false;
        }

        $isBound = $handler->getNativeReflection()->getProperty($propertyName)->getAttributes(Bind::class) !== [];

        return $isBound && $this->isAuthorized($handler);
    }

    public function isAlwaysWritten(PropertyReflection $property, string $propertyName): bool
    {
        return false;
    }

    public function isInitialized(PropertyReflection $property, string $propertyName): bool
    {
        return false;
    }

    /**
     * Whether the command the handler's handle() takes carries #[Authorize].
     */
    private function isAuthorized(ClassReflection $handler): bool
    {
        if (! $handler->hasNativeMethod('handle')) {
            return false;
        }

        $parameters = $handler->getNativeMethod('handle')->getOnlyVariant()->getParameters();
        $commands = $parameters === [] ? [] : $parameters[0]->getType()->getObjectClassNames();

        return array_any($commands, $this->carriesAuthorize(...));
    }

    private function carriesAuthorize(string $command): bool
    {
        if (! $this->reflections->hasClass($command)) {
            return false;
        }

        return $this->reflections->getClass($command)->getNativeReflection()->getAttributes(Authorize::class) !== [];
    }
}
