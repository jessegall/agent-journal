<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Reflection\Exceptions\QuestionNotNegatable;

/**
 * A Reflector's yes-or-no questions turned around, so a caller reads $type->not()->is(X) instead of a bang. It asks
 * the wrapped Reflector the same question and answers the opposite, so every question the Reflector answers with a
 * bool works here with no second copy; any other method is refused.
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
     * @param  list<mixed>  $arguments
     *
     * @throws QuestionNotNegatable
     */
    public function __call(string $method, array $arguments): bool
    {
        $isTrue = $this->type->{$method}(...$arguments);

        if (! $this->isIsTrueBoolean($isTrue)) {
            throw QuestionNotNegatable::for($method);
        }

        return ! $isTrue;
    }

    /**
     * Whether the answer is a boolean.
     *
     * @phpstan-assert-if-true bool $isTrue
     */
    private function isIsTrueBoolean(mixed $isTrue): bool
    {
        return is_bool($isTrue);
    }
}
