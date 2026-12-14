<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each class whose toArray() only returns its own properties under keys, perhaps unwrapping an enum's value, as
 * Class|path:line; which of them are value classes is asked of the running code afterwards.
 *
 * @extends CodeValidator<string>
 */
final readonly class RenamingToArrayScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'renaming-to-array-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $method = $class->getMethod('toArray');

            if ($method instanceof ClassMethod && self::isOnlyRenaming($method)) {
                $name = $class->namespacedName?->toString() ?? '';
                $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);
                $line = $method->getStartLine();

                $findings[] = "{$name}|{$path}:{$line}";
            }
        }

        return $findings;
    }

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function isOnlyRenaming(ClassMethod $method): bool
    {
        $statements = $method->stmts ?? [];

        if (count($statements) !== 1 || ! $statements[0] instanceof Return_ || ! $statements[0]->expr instanceof Array_) {
            return false;
        }

        foreach ($statements[0]->expr->items as $item) {
            if ($item->key === null || ! self::readsSelfProperty($item->value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * $this->name, or $this->name->value of an enum property.
     */
    private static function readsSelfProperty(Node $value): bool
    {
        if ($value instanceof PropertyFetch && $value->name instanceof Identifier && $value->name->toString() === 'value') {
            $value = $value->var;
        }

        return $value instanceof PropertyFetch && $value->var instanceof Variable && $value->var->name === 'this';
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
