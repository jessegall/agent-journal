<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Attributes\Registers;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The name of a record type written by hand. Its owner registers it once with the record's class, and everyone else names
 * the class: a name spelled anew somewhere, such as before a colon in a lock's key, silently matches nothing once the
 * owner changes it. Each fault is "line<TAB>the name as it is written".
 *
 * @extends CodeValidator<array{type: string, location: string}>
 */
final readonly class RecordTypeNameValidator extends CodeValidator
{
    /**
     * The argument of Registers that names each record type with its class.
     */
    private const string REGISTERING_ARGUMENT = 'models';

    /**
     * A text that starts with a record type's name and a colon, also after signs such as [[, with the name as its first
     * group.
     */
    private const string NAME_BEFORE_COLON = '/^[^A-Za-z\s]*([a-z][a-z_]+):/';

    /**
     * The end of the name of a constant that holds a record type.
     */
    private const string TYPE_CONSTANT = '/_TYPE$/';

    /**
     * The class that names a record by its type and id.
     */
    private const string REFERENCE_CLASS = 'RecordReference';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'record-type-name:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];
        $path = substr($file->path, strlen(base_path()) + 1);

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($facts, ...self::registeredOn($class));

            foreach (self::writtenIn($class) as [$type, $line]) {
                $facts[] = [
                    'type' => $type,
                    'location' => "{$path}:{$line}",
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $registered = [];

        foreach ($all as $fact) {
            if ($fact['location'] === '') {
                $registered[$fact['type']] = true;
            }
        }

        $faults = array_filter($all, static fn (array $fact): bool => $fact['location'] !== '' && isset($registered[$fact['type']]));

        return array_values(array_unique(array_map(static fn (array $fault): string => "{$fault['location']}\t{$fault['type']}", $faults)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name the record by its class: RecordReference::to(Project::class, $id), or the subject class its domain offers, '
            .'and read one with RecordReference::fromText(). Only the models of a domain\'s Registers write the name.';
    }

    /**
     * The names the class registers.
     *
     * @param  Class_  $class
     * @return list<array{type: string, location: string}>
     */
    private static function registeredOn(Class_ $class): array
    {
        $facts = [];

        $attributes = array_filter(
            NodeIndex::findInstanceOf($class->attrGroups, Attribute::class),
            static fn (Attribute $attribute): bool => $attribute->name->getLast() === class_basename(Registers::class),
        );

        $models = array_filter(
            array_merge([], ...array_column($attributes, 'args')),
            static fn (Arg $argument): bool => $argument->name?->toString() === self::REGISTERING_ARGUMENT,
        );

        foreach (NodeIndex::findInstanceOf(array_values($models), ArrayItem::class) as $item) {
            if ($item->key instanceof String_) {
                $facts[] = [
                    'type' => $item->key->value,
                    'location' => '',
                ];
            }
        }

        return $facts;
    }

    /**
     * The names that may be a record type's, with their lines: before a colon, in a constant of a type, or given to a
     * reference.
     *
     * @param  Class_  $class
     * @return list<array{string, int}>
     */
    private static function writtenIn(Class_ $class): array
    {
        $written = [];

        foreach ([
            ...NodeIndex::findInstanceOf($class, String_::class),
            ...NodeIndex::findInstanceOf($class, InterpolatedStringPart::class),
        ] as $text) {
            if (self::regexMatch(self::NAME_BEFORE_COLON, $text->value, $found) === 1) {
                $written[] = [$found[1], $text->getStartLine()];
            }
        }

        foreach (NodeIndex::findInstanceOf($class, ClassConst::class) as $constant) {
            foreach ($constant->consts as $item) {
                $isType = self::regexMatch(self::TYPE_CONSTANT, $item->name->toString()) === 1;

                if ($isType && $item->value instanceof String_) {
                    $written[] = [$item->value->value, $item->getStartLine()];
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($class, New_::class) as $creation) {
            $isReference = $creation->class instanceof Name && $creation->class->getLast() === self::REFERENCE_CLASS;
            $first = $isReference ? ($creation->getArgs()[0]->value ?? null) : null;

            if ($first instanceof String_) {
                $written[] = [$first->value, $first->getStartLine()];
            }
        }

        return $written;
    }

    // ----------[ Tests ]----------

    /**
     * A record type written by hand is found in each way it is written.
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
                        'a name before a colon, also after signs, in a constant and given to a reference are found; the registration, a word no domain registers and a reference by class are not',
                        ['tests/Fixtures/RecordTypeNames'],
                        [
                            "tests/Fixtures/RecordTypeNames/ShelfLock.php:36\tshelf",
                            "tests/Fixtures/RecordTypeNames/ShelfLock.php:31\tshelf",
                            "tests/Fixtures/RecordTypeNames/ShelfLock.php:51\tshelf",
                            "tests/Fixtures/RecordTypeNames/ShelfLock.php:14\tshelf",
                            "tests/Fixtures/RecordTypeNames/ShelfLock.php:41\tshelf",
                        ],
                    ),
                ];
            }
        };
    }
}
