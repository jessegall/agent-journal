<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Attributes\RawData;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Fields that belong together are a typed class: no property of the project is read by a key written in the code, and no
 * promoted property is a bag of values. A property marked #[RawData] is read by key in its own class alone, and one
 * marked #[KeyedByName] is a map whose keys are names from the data.
 *
 * @phpstan-type Fact array{type: string, line: int, class: string, name: string, extends: list<string>, raw: bool}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class KeyedReadValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'keyed-reads:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $class) {
            array_push($facts, ...self::factsOf($class));
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $parents = [];
        $properties = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] === 'class') {
                $parents[$fact['class']] = $fact['extends'];
            }

            if ($fact['type'] === 'property') {
                $properties[$fact['name']][$fact['class']] = $fact['raw'];
            }
        }

        $findings = [];

        foreach ($facts as $path => $fileFacts) {
            foreach ($fileFacts as $fact) {
                $isFault = match ($fact['type']) {
                    'read' => self::isFaultyRead($fact, $properties, $parents),
                    'bag' => true,
                    default => false,
                };

                if ($isFault) {
                    $findings[] = basename($path).":{$fact['line']} {$fact['type']} {$fact['name']}";
                }
            }
        }

        sort($findings, SORT_NATURAL);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Fields that belong together are a typed class: give the object a property or a method for each, or '
            .'mark data from outside #[RawData], or a map keyed by names #[KeyedByName].';
    }

    // ----------[ Internals ]----------

    /**
     * Whether the read is of a property of the project, and not of raw data in the class that holds it. A read on $this is
     * judged by the property of the class or one above it, so a framework's own property is left alone.
     *
     * @param  Fact  $fact
     * @param  array<string, array<string, bool>>  $properties
     * @param  array<string, list<string>>  $parents
     * @return bool
     */
    private static function isFaultyRead(array $fact, array $properties, array $parents): bool
    {
        if (! $fact['raw']) {
            return isset($properties[$fact['name']]);
        }

        $queue = [$fact['class']];

        while ($queue !== []) {
            $class = array_shift($queue);

            if (isset($properties[$fact['name']][$class])) {
                return ! $properties[$fact['name']][$class];
            }

            array_push($queue, ...$parents[$class] ?? []);
        }

        return false;
    }

    /**
     * @param  Stmt\ClassLike  $class
     * @return list<Fact>
     */
    private static function factsOf(Stmt\ClassLike $class): array
    {
        $name = $class->namespacedName?->toString() ?? "anonymous:{$class->getStartLine()}";
        $facts = [self::fact('class', $class->getStartLine(), $name, extends: self::parentsOf($class))];

        $marked = self::markedOn($class);

        foreach (self::documentedOn($class) as $documented) {
            $facts[] = self::fact('property', $class->getStartLine(), $name, $documented, raw: in_array($documented, $marked, true));
        }

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $item) {
                $facts[] = self::fact('property', $item->getStartLine(), $name, $item->name->toString(), raw: self::isRaw($property->attrGroups));
            }
        }

        foreach ($class->getMethods() as $method) {
            array_push($facts, ...self::promotedFactsOf($method, $name), ...self::readFactsOf($method, $name));
        }

        foreach ($class->stmts as $statement) {
            if ($statement instanceof Stmt\Property) {
                foreach ($statement->hooks as $hook) {
                    array_push($facts, ...self::readFactsOf($hook, $name));
                }
            }
        }

        return $facts;
    }

    /**
     * @param  string  $type
     * @param  int  $line
     * @param  string  $class
     * @param  string  $name
     * @param  list<string>  $extends
     * @param  bool  $raw
     * @return Fact
     */
    private static function fact(
        string $type,
        int $line,
        string $class,
        string $name = '',
        array $extends = [],
        bool $raw = false,
    ): array {
        return [
            'type' => $type,
            'line' => $line,
            'class' => $class,
            'name' => $name,
            'extends' => $extends,
            'raw' => $raw,
        ];
    }

    /**
     * @param  Stmt\ClassLike  $class
     * @return list<string>
     */
    private static function parentsOf(Stmt\ClassLike $class): array
    {
        $names = [];

        if ($class instanceof Stmt\Class_ && $class->extends !== null) {
            $names[] = $class->extends->toString();
        }

        foreach ($class->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                $names[] = $trait->toString();
            }
        }

        return $names;
    }

    /**
     * @param  array<Node\AttributeGroup>  $groups
     * @return bool
     */
    private static function isRaw(array $groups): bool
    {
        return self::isMarked($groups, RawData::class);
    }

    /**
     * @param  array<Node\AttributeGroup>  $groups
     * @param  class-string  $mark
     * @return bool
     */
    private static function isMarked(array $groups, string $mark): bool
    {
        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === $mark) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The properties the class's doc comment names, such as the columns of a model.
     *
     * @param  Stmt\ClassLike  $class
     * @return list<string>
     */
    private static function documentedOn(Stmt\ClassLike $class): array
    {
        $comment = $class->getDocComment()?->getText() ?? '';

        self::regexMatchAll('/@property(?:-read)?\s+[^$\n]+\$(\w+)/', $comment, $matches);

        return $matches[1] ?? [];
    }

    /**
     * The properties the class marks as raw data by name, for one that has no declaration to mark.
     *
     * @param  Stmt\ClassLike  $class
     * @return list<string>
     */
    private static function markedOn(Stmt\ClassLike $class): array
    {
        $names = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $named = $attribute->args[1]->value ?? null;

                if ($attribute->name->toString() === RawData::class && $named instanceof Node\Scalar\String_) {
                    $names[] = $named->value;
                }
            }
        }

        return $names;
    }

    /**
     * @param  Stmt\ClassMethod  $method
     * @param  string  $class
     * @return list<Fact>
     */
    private static function promotedFactsOf(Stmt\ClassMethod $method, string $class): array
    {
        $facts = [];
        $comment = $method->getDocComment()?->getText() ?? '';

        foreach ($method->params as $parameter) {
            if ($parameter->flags === 0 || ! $parameter->var instanceof Expr\Variable) {
                continue;
            }

            $name = (string) $parameter->var->name;
            $isRaw = self::isRaw($parameter->attrGroups);

            $facts[] = self::fact('property', $parameter->getStartLine(), $class, $name, raw: $isRaw);

            $documented = $comment.($parameter->getDocComment()?->getText() ?? '');
            $bag = '/(@param|@var)\s+array<string,\s*(mixed|[^<>]+\|[^<>]+)>(\|\w+)?(\s+\$'.$name.'\b|\s*\*\/)/';

            if (! $isRaw && ! self::isMarked($parameter->attrGroups, KeyedByName::class) && self::regexMatch($bag, $documented) === 1) {
                $facts[] = self::fact('bag', $parameter->getStartLine(), $class, $name);
            }
        }

        return $facts;
    }

    /**
     * The reads by a written key in the body, on a property or on a local that holds one.
     *
     * @param  Stmt\ClassMethod|Node\PropertyHook  $body
     * @param  string  $class
     * @return list<Fact>
     */
    private static function readFactsOf(Stmt\ClassMethod|Node\PropertyHook $body, string $class): array
    {
        $statements = $body->getStmts() ?? [];
        $held = [];

        foreach (NodeIndex::findInstanceOf($statements, Expr\Assign::class) as $assign) {
            $fetch = self::propertyIn($assign->expr);

            if ($assign->var instanceof Expr\Variable && is_string($assign->var->name) && $fetch !== null) {
                $held[$assign->var->name] = $fetch;
            }
        }

        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, Expr\ArrayDimFetch::class) as $read) {
            if (! $read->dim instanceof Node\Scalar\String_) {
                continue;
            }

            $fetch = $read->var instanceof Expr\Variable && is_string($read->var->name)
                ? ($held[$read->var->name] ?? null)
                : self::propertyIn($read->var);

            if ($fetch !== null && $fetch->name instanceof Node\Identifier) {
                $onThis = $fetch->var instanceof Expr\Variable && $fetch->var->name === 'this';

                $facts[] = self::fact('read', $read->getStartLine(), $class, $fetch->name->toString(), raw: $onThis);
            }
        }

        return $facts;
    }

    /**
     * @param  Expr  $expression
     * @return Expr\PropertyFetch|Expr\NullsafePropertyFetch|null
     */
    private static function propertyIn(Expr $expression): Expr\PropertyFetch|Expr\NullsafePropertyFetch|null
    {
        if ($expression instanceof Expr\BinaryOp\Coalesce) {
            return self::propertyIn($expression->left);
        }

        if ($expression instanceof Expr\PropertyFetch || $expression instanceof Expr\NullsafePropertyFetch) {
            return $expression;
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'reads by a written key and bags of values are found, and marked data is not',
                        ['tests/Fixtures/KeyedReads'],
                        [
                            'Envelope.php:22 bag extra',
                            'Envelope.php:34 read values',
                            'Envelope.php:39 read headers',
                            'Reader.php:11 read values',
                            'Reader.php:16 read payload',
                            'Reader.php:23 read values',
                        ],
                    ),
                ];
            }
        };
    }
}
