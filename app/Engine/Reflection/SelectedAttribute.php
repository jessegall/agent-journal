<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Reflection\Exceptions\AttributeBuiltRecursively;
use App\Engine\Reflection\Exceptions\AttributeTypeUnexpected;

/**
 * One attribute of a selection, seen as the class the selection asked for: its name and arguments without building
 * it, and its instance.
 *
 * @template A of object
 */
final class SelectedAttribute
{
    /**
     * @param  DeclaredAttribute  $occurrence
     * @param  class-string<A>  $type
     */
    public function __construct(private readonly DeclaredAttribute $occurrence, private readonly string $type) {}

    /**
     * The class name of the attribute.
     */
    public function name(): string
    {
        return $this->occurrence->name();
    }

    /**
     * The arguments of the attribute as written.
     *
     * @return array<int|string, mixed>
     */
    public function arguments(): array
    {
        return $this->occurrence->arguments();
    }

    /**
     * The attribute built as its class, checked against the requested type.
     *
     * @return A
     *
     * @throws AttributeBuiltRecursively
     * @throws AttributeTypeUnexpected
     */
    public function instance(): object
    {
        return $this->typed($this->occurrence->instance());
    }

    /**
     * A new build of the attribute, never kept or shared, for a reader whose use changes the object it is given, such
     * as a validation rule a normalizer rewrites.
     *
     * @return A
     *
     * @throws AttributeTypeUnexpected
     */
    public function freshInstance(): object
    {
        return $this->typed($this->occurrence->freshInstance());
    }

    /**
     * Checks the built attribute is of the requested type and gives it back.
     *
     * @param  object  $instance
     * @return A
     *
     * @throws AttributeTypeUnexpected
     */
    private function typed(object $instance): object
    {
        if (! $this->hasRequestedType($instance)) {
            throw AttributeTypeUnexpected::for($this->name(), $this->type);
        }

        return $instance;
    }

    /**
     * Whether the built attribute is of the requested type.
     *
     * @param  object  $instance
     *
     * @phpstan-assert-if-true A $instance
     *
     * @return bool
     */
    private function hasRequestedType(object $instance): bool
    {
        return $instance instanceof $this->type;
    }
}
