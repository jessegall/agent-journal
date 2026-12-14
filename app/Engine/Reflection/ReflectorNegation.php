<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Reflection\Exceptions\QuestionNotNegatable;

/**
 * A Reflector's yes-or-no questions turned around, so a caller reads $type->not()->is(X) instead of a bang. It forwards
 * each question to the wrapped Reflector and returns the opposite; any other method is refused.
 *
 * @template-covariant T of object
 *
 * @mixin Reflector<T>
 */
final readonly class ReflectorNegation
{
    /**
     * @param  Reflector<T>  $type
     */
    public function __construct(private Reflector $type) {}

    /**
     * Answers a yes or no question of the type, turned around.
     *
     * @param  string  $method
     * @param  list<mixed>  $arguments
     * @return bool
     *
     * @throws QuestionNotNegatable
     */
    public function __call(string $method, array $arguments): bool
    {
        $isTrue = $this->type->{$method}(...$arguments);

        if (! $this->isBooleanResult($isTrue)) {
            throw QuestionNotNegatable::for($method);
        }

        return ! $isTrue;
    }

    /**
     * Whether the answer is a boolean.
     *
     * @param  mixed  $isTrue
     *
     * @phpstan-assert-if-true bool $isTrue
     *
     * @return bool
     */
    private function isBooleanResult(mixed $isTrue): bool
    {
        return is_bool($isTrue);
    }
}
