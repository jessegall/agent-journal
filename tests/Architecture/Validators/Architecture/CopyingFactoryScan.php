<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each static fromX() factory of one parameter whose only statement builds its own class from that parameter's
 * properties, perhaps an enum's value, as Class|path:line; which of them are value classes is asked of the running
 * code afterwards.
 *
 * @extends CodeValidator<string>
 */
final readonly class CopyingFactoryScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'copying-factory-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach ($class->getMethods() as $method) {
                if (self::isCopying($method)) {
                    $name = $class->namespacedName?->toString() ?? '';

                    $findings[] = "{$name}|{$path}:{$method->getStartLine()}";
                }
            }
        }

        return $findings;
    }

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function isCopying(ClassMethod $method): bool
    {
        $isFactory = $method->isStatic() && str_starts_with($method->name->toString(), 'from');
        $statements = $method->stmts ?? [];

        if (! $isFactory || count($method->params) !== 1 || count($statements) !== 1) {
            return false;
        }

        $source = $method->params[0]->var;
        $built = $statements[0] instanceof Return_ ? $statements[0]->expr : null;
        $values = $built instanceof Expr ? self::valuesOf($built) : [];

        if (! $source instanceof Variable || ! is_string($source->name) || $values === []) {
            return false;
        }

        $name = $source->name;

        return array_filter($values, fn (Expr $value) => ! self::readsPropertyOf($value, $name)) === [];
    }

    /**
     * The values a new self(...) or self::from([...]) is built from; nothing for any other expression.
     *
     * @param  Expr  $built
     * @return list<Expr>
     */
    private static function valuesOf(Expr $built): array
    {
        if ($built instanceof New_ && self::isSelf($built->class)) {
            return array_values(array_map(fn (Arg $argument) => $argument->value, $built->getArgs()));
        }

        $isFrom = $built instanceof StaticCall && self::isSelf($built->class) && $built->name instanceof Identifier
            && $built->name->toString() === 'from' && ! $built->isPartialFunctionApplication();

        $array = $isFrom && count($built->getArgs()) === 1 ? $built->getArgs()[0]->value : null;

        if (! $array instanceof Array_) {
            return [];
        }

        return array_values(array_map(fn (ArrayItem $item) => $item->value, $array->items));
    }

    /**
     * @param  mixed  $class
     * @return bool
     */
    private static function isSelf(mixed $class): bool
    {
        return $class instanceof Name && in_array($class->toString(), ['self', 'static'], true);
    }

    /**
     * $source->name, or $source->name->value of an enum property.
     */
    private static function readsPropertyOf(Expr $value, string $source): bool
    {
        $isEnumValue = $value instanceof PropertyFetch && $value->name instanceof Identifier
            && $value->name->toString() === 'value';

        if ($isEnumValue && $value->var instanceof PropertyFetch) {
            $value = $value->var;
        }

        return $value instanceof PropertyFetch && $value->var instanceof Variable && $value->var->name === $source;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
