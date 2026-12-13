<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\RecordDataWriter;

/**
 * A model never builds its reader, its list item or its actions: toRecordReader(), toListItem() and recordActions() are
 * each return X::from($this), the building in the Data's from<Model>() method.
 *
 * @extends CodeValidator<string>
 */
final readonly class RecordDataValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The methods that hand a model's reader and list item to a page.
     */
    public const array BUILDERS = [
        'toRecordReader',
        'toListItem',
        'recordActions',
    ];

    /**
     * The contracts of a record a page shows.
     */
    private const array RECORD_CONTRACTS = [
        'ListedRecord',
        'ReadableRecord',
        'ActionableRecord',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'record-data:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! self::isRecord($class)) {
                continue;
            }

            foreach (self::BUILDERS as $name) {
                $builder = $class->getMethod($name);

                if ($builder !== null && $builder->stmts !== null && ! self::isOneLine($builder)) {
                    $faults[] = "{$builder->getStartLine()}\t{$class->name}::{$name}() builds its value itself";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Build the reader or list item in its Data class. Move them all with php tools/refactor record-data --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new RecordDataWriter();
    }

    /**
     * Whether the class is a record a page shows: it implements ListedRecord, ReadableRecord or ActionableRecord.
     */
    public static function isRecord(Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            if (in_array($interface->getLast(), self::RECORD_CONTRACTS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the method only hands the record to a Data class: return X::from($this).
     */
    public static function isOneLine(ClassMethod $builder): bool
    {
        $statements = $builder->stmts ?? [];
        $returned = $statements[0] ?? null;
        $call = $returned instanceof Return_ ? $returned->expr : null;

        return count($statements) === 1
            && $call instanceof StaticCall
            && $call->class instanceof Name
            && ! $call->class->isSpecialClassName()
            && $call->name instanceof Identifier
            && $call->name->toString() === 'from'
            && count($call->args) === 1
            && self::isSelfReference($call->args[0]->value ?? null);
    }

    /**
     * Whether the value is $this.
     */
    private static function isSelfReference(mixed $value): bool
    {
        return $value instanceof Variable && $value->name === 'this';
    }

    // ----------[ Tests ]----------

    /**
     * A reader built in the model is found; a list item handed to its Data class passes.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a reader built in the model is found and a list item handed to its Data class passes',
                        [
                            'tests/Fixtures/RecordData/Shelf.php',
                        ],
                        [
                            "22\tShelf::toRecordReader() builds its value itself",
                        ],
                    ),
                ];
            }
        };
    }
}
