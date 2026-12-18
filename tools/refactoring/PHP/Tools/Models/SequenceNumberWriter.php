<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\SequenceNumberAssignment;
use Tests\Architecture\Support\SequenceNumberReader;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ModelRelationReader;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what SequenceNumberValidator finds: a model that numbers a column by hand gets #[SequenceNumber('column')], or
 * #[SequenceNumber('column')], which a child model counts under its root, and the
 * statement that set the column goes, with the local only it read. Run as php tools/refactor sequence-numbers [--apply].
 */
final class SequenceNumberWriter extends RefactorTool
{
    /**
     * The words of the files that can number a column by hand.
     */
    private const array MENTIONS = [
        'NumberAllocator::',
        "->max('",
    ];

    /**
     * The relation type whose records a number counts among.
     */
    private const string BELONGS_TO = 'belongsTo';

    /**
     * The start of the name of a method that saves a record.
     */
    private const string SAVE = 'save';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeAttributes(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Marks each column a model numbers by hand with the attribute and removes the hand-worked number.
     */
    private function writeAttributes(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $name = $class->namespacedName?->toString();

                $isModel = $name !== null && ($types->isBelow($name, Model::class) || $types->isBelow($name, ChildModel::class));

                if ($isModel) {
                    self::writeAttributesIn($file, $class);
                }
            }
        }
    }

    /**
     * Marks each column the class numbers by hand and removes the statements that numbered it; lists what it leaves.
     */
    private static function writeAttributesIn(TreeFile $file, Class_ $class): void
    {
        foreach (SequenceNumberReader::assignmentsIn($class) as $assignment) {
            $among = self::amongOf($assignment, $class);
            $refusal = self::refusalOf($assignment, $class, $among);

            if ($refusal !== null) {
                $line = $assignment->statement->getStartLine();

                fwrite(STDERR, "by hand: {$file->path}:{$line}: {$assignment->column}: {$refusal}\n");

                continue;
            }

            self::mark($file, $class, $assignment->column);

            self::removeStatementOf($assignment->statement);

            if ($assignment->local !== null) {
                self::removeStatementOf($assignment->local->getAttribute('parent'));
            }

            $file->markChanged();
        }
    }

    /**
     * The relation the number counts among: an empty one for the model's whole sequence, the one belongsTo of the
     * counted record's class otherwise, and none when the record is no parameter of such a class.
     *
     * @param  SequenceNumberAssignment  $assignment
     * @param  Class_  $class
     * @return Option<Option<string>>
     */
    private static function amongOf(SequenceNumberAssignment $assignment, Class_ $class): Option
    {
        $record = $assignment->record;

        if ($record === null) {
            return new Some(new None());
        }

        $recordType = $record instanceof Variable && is_string($record->name)
            ? TreeTypeReader::variableTypeOf($record->name, $record, $class)
            : null;

        $relations = [];

        foreach (ModelRelationReader::of($class) as [$method, $type, $related]) {
            if ($type === self::BELONGS_TO && $related === $recordType) {
                $relations[] = $method;
            }
        }

        if (count($relations) === 1) {
            return new Some(new Some($relations[0]));
        }

        return new None();
    }

    /**
     * The relation #[SequenceNumber] counts under for the class: its root for a child model, none for a root model.
     *
     * @param  Class_  $class
     * @return Option<string>
     */
    private static function expectedAmongOf(Class_ $class): Option
    {
        $isChild = $class->extends !== null && CodebaseTree::resolvedNameOf($class->extends) === ChildModel::class;

        if ($isChild) {
            return new Some('root');
        }

        return new None();
    }

    /**
     * Why the number is left for a hand fix; none when the attribute can take its place.
     *
     * @param  SequenceNumberAssignment  $assignment
     * @param  Class_  $class
     * @param  Option<Option<string>>  $among
     * @return string|null
     */
    private static function refusalOf(SequenceNumberAssignment $assignment, Class_ $class, Option $among = new None()): string|null
    {
        if ($among->isEmpty()) {
            return 'the records it counts under belong to no one belongsTo relation of the model';
        }

        $expected = self::expectedAmongOf($class);

        if (! $among->get()->isSameAs($expected)) {
            return 'a child model counts under its root and a root model takes its sequence';
        }

        if ($assignment->countedColumn !== $assignment->column) {
            return "it counts {$assignment->countedColumn}, not the column it sets";
        }

        if (self::isLocalReadElsewhere($assignment)) {
            return 'its local is read elsewhere';
        }

        if (self::isReadBeforeSave($assignment)) {
            return 'the method reads the column before the record is saved';
        }

        return null;
    }

    /**
     * Whether the method reads the local the number passes through anywhere but in the statement that sets the column.
     */
    private static function isLocalReadElsewhere(SequenceNumberAssignment $assignment): bool
    {
        $local = $assignment->local?->var;

        if (! $local instanceof Variable || ! is_string($local->name)) {
            return false;
        }

        $uses = 0;

        foreach (TreeFile::findIn($assignment->method, self::isVariable(...)) as $variable) {
            if (TreeTypeReader::isVariableNamed($variable, $local->name)) {
                $uses++;
            }
        }

        return $uses > 2;
    }

    /**
     * Whether the method reads the column of the record after setting it and before the record's first save, where the
     * attribute has not numbered it yet.
     */
    private static function isReadBeforeSave(SequenceNumberAssignment $assignment): bool
    {
        $record = $assignment->target->var;

        if (! $record instanceof Variable || ! is_string($record->name)) {
            return true;
        }

        $setAt = $assignment->statement->getEndFilePos();
        $saved = self::firstSaveOf($assignment->method, $record->name, $setAt);

        foreach (TreeFile::findIn($assignment->method, self::isPropertyRead(...)) as $read) {
            $isBetween = $read->getStartFilePos() > $setAt && $read->getStartFilePos() < $saved;
            $isSecondRead = $read !== $assignment->target && self::isColumnOf($read, $record->name, $assignment->column);

            if ($isBetween && $isSecondRead) {
                return true;
            }
        }

        return false;
    }

    /**
     * Where the method first saves the record after the position; the end of the method's reach when it never does.
     */
    private static function firstSaveOf(ClassMethod $method, string $record, int $after): int
    {
        $saved = PHP_INT_MAX;

        foreach (TreeFile::findIn($method, self::isSaveCall(...)) as $save) {
            $isLaterSave = $save instanceof MethodCall && TreeTypeReader::isVariableNamed($save->var, $record)
                && $save->getStartFilePos() > $after;

            if ($isLaterSave) {
                $saved = min($saved, $save->getStartFilePos());
            }
        }

        return $saved;
    }

    /**
     * Whether the node reads the column of the record the variable holds.
     */
    private static function isColumnOf(Node $read, string $record, string $column): bool
    {
        return $read instanceof PropertyFetch && TreeTypeReader::isVariableNamed($read->var, $record)
            && $read->name instanceof Identifier && $read->name->toString() === $column;
    }

    /**
     * Puts #[SequenceNumber] for the column on the class, unless the class carries it already.
     */
    private static function mark(TreeFile $file, Class_ $class, string $column): void
    {
        if (self::isMarked($class, $column)) {
            return;
        }

        $arguments = [
            new Arg(new String_($column)),
        ];

        $short = ClassNameText::shortName(SequenceNumber::class);
        $name = new Name($short, ['resolvedName' => new FullyQualified(SequenceNumber::class)]);

        $class->attrGroups = [
            ...$class->attrGroups,
            new AttributeGroup([new Attribute($name, $arguments)]),
        ];

        $file->import(SequenceNumber::class);
    }

    /**
     * Whether the class carries #[SequenceNumber] for the column.
     */
    private static function isMarked(Class_ $class, string $column): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $first = $attribute->args[0]->value ?? null;

                $isColumnMark = CodebaseTree::resolvedNameOf($attribute->name) === SequenceNumber::class
                    && $first instanceof String_ && $first->value === $column;

                if ($isColumnMark) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Takes the statement out of the statements around it.
     */
    private static function removeStatementOf(mixed $statement): void
    {
        $parent = $statement instanceof Node ? $statement->getAttribute('parent') : null;

        if ($parent === null || ! property_exists($parent, 'stmts') || ! is_array($parent->stmts)) {
            return;
        }

        $siblings = array_values($parent->stmts);
        $position = array_search($statement, $siblings, true);

        if ($position !== false) {
            array_splice($siblings, $position, 1);

            $parent->stmts = $siblings;
        }
    }

    /**
     * Whether the node calls a method that saves a record.
     */
    private static function isSaveCall(Node $node): bool
    {
        return $node instanceof MethodCall && $node->name instanceof Identifier
            && str_starts_with($node->name->toString(), self::SAVE);
    }

    /**
     * Whether the node is a variable.
     */
    private static function isVariable(Node $node): bool
    {
        return $node instanceof Variable;
    }

    /**
     * Whether the node reads a property.
     */
    private static function isPropertyRead(Node $node): bool
    {
        return $node instanceof PropertyFetch;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on models numbered from their sequence, among a parent and from the highest place, and on one it leaves.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'each hand-worked number becomes the attribute; a place whose local is read again is left',
                        new SequenceNumberWriter(),
                        [
                            'tests/Fixtures/RefactorTools/SequenceNumbers/Bookcase.php',
                            'tests/Fixtures/RefactorTools/SequenceNumbers/Shelf.php',
                            'tests/Fixtures/RefactorTools/SequenceNumbers/Bracket.php',
                            'tests/Fixtures/RefactorTools/SequenceNumbers/Clock.php',
                        ],
                    ),
                ];
            }
        };
    }
}
