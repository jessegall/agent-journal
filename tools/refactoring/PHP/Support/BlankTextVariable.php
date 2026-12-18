<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tools\Refactoring\PHP\Support\Exceptions\BlankDefaultLeft;

/**
 * A text of a method that may be blank and becomes an Option: a parameter, a promoted property, or a local that one
 * statement of the method gives its value.
 */
final readonly class BlankTextVariable
{
    /**
     * @param  ClassLike  $class
     * @param  ClassMethod  $method
     * @param  Param|Assign  $source  the parameter, or the one assignment that gives the local its value
     */
    public function __construct(
        public ClassLike $class,
        public ClassMethod $method,
        public Param|Assign $source,
    ) {}

    /**
     * The local the assignment gives its value, as a statement of a method's own body.
     *
     * @param  Assign  $assignment
     * @return self
     *
     * @throws BlankDefaultLeft when the assignment gives no plain local of a method its value
     */
    public static function ofLocal(Assign $assignment): self
    {
        $line = $assignment->getStartLine();
        $method = TreeMethod::functionOf($assignment);
        $class = TreeMethod::classOf($assignment);

        if (! self::isLocalStatement($assignment) || ! $method instanceof ClassMethod || $class === null) {
            throw BlankDefaultLeft::because("given to a value that is no local of a method at line {$line}");
        }

        $local = new self($class, $method, $assignment);

        if ($local->isParameter()) {
            throw BlankDefaultLeft::because("a parameter given another value at line {$line}");
        }

        return $local;
    }

    /**
     * Whether the assignment is a statement of its own that gives a plain local of a method of a named class its value.
     */
    public static function isLocalStatement(Assign $assignment): bool
    {
        $variable = $assignment->var;
        $isStatement = $assignment->getAttribute('parent') instanceof Expression;
        $isPlain = $variable instanceof Variable && is_string($variable->name) && $variable->name !== 'this';
        $isInMethod = TreeMethod::functionOf($assignment) instanceof ClassMethod && TreeMethod::classOf($assignment) !== null;

        return $isStatement && $isPlain && $isInMethod;
    }

    /**
     * The text's name without its dollar sign.
     */
    public function name(): string
    {
        /** @var Variable $variable a parameter, or the plain local ofLocal() accepted */
        $variable = $this->source->var;
        /** @var string $name a parameter and a plain local are named in the code itself */
        $name = $variable->name;

        return $name;
    }

    /**
     * Whether the text is a property of the class too.
     */
    public function isPromoted(): bool
    {
        return $this->source instanceof Param && $this->source->isPromoted();
    }

    /**
     * Whether the node is the local as the assignment that gives its value writes it.
     */
    public function isDefinition(Node $node): bool
    {
        return $this->source instanceof Assign && $this->source->var === $node;
    }

    /**
     * Whether a parameter of the method has the local's name.
     */
    private function isParameter(): bool
    {
        foreach ($this->method->params as $parameter) {
            if ($parameter->var instanceof Variable && $parameter->var->name === $this->name()) {
                return true;
            }
        }

        return false;
    }
}
