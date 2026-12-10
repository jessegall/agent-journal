<?php

declare(strict_types=1);

namespace App\Deprecated\States\Declarations;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\StateParticipant;
use App\Engine\Reflection\ReflectedMethod;

/**
 * An effective method on a registered state class.
 *
 * @deprecated
 */
final readonly class StateMethod
{
    /**
     * @param  class-string<StateParticipant>  $stateClass
     * @param  class-string  $declaringClass
     */
    private function __construct(
        public string $stateClass,
        public string $declaringClass,
        public string $name,
    ) {}

    /**
     * @param  class-string<AgentState>  $class
     */
    public static function scripted(string $class, string $name): self
    {
        return new self($class, $class, $name);
    }

    /**
     * @param  class-string<StateParticipant>  $class
     */
    public static function fromMethod(string $class, ReflectedMethod $method): self
    {
        return new self(
            $class,
            $method->declaringClass()->name(),
            $method->name(),
        );
    }
}
