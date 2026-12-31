<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\States\Attributes\State;
use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A state that no #[Registers] names under states: is saved for an agent and never called. Each fault is
 * "file:line<TAB>fault".
 *
 * @extends CodeValidator<array{class: string, isListed: bool, place: string}>
 */
final readonly class UnlistedStateValidator extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! $class->isAbstract() && self::attributesOf($class, State::class) !== []) {
                $facts[] = [
                    'class' => (string) $class->namespacedName,
                    'isListed' => false,
                    'place' => "{$relative}:{$class->getStartLine()}",
                ];
            }

            foreach (self::listedBy($class) as $listed) {
                $facts[] = [
                    'class' => $listed,
                    'isListed' => true,
                    'place' => $relative,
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
        $listed = array_column(array_filter($all, static fn (array $fact): bool => $fact['isListed']), 'class');
        $faults = [];

        foreach ($all as $fact) {
            if (! $fact['isListed'] && ! in_array($fact['class'], $listed, true)) {
                $faults[] = "{$fact['place']}\tThe state {$fact['class']} is in no states: list of #[Registers]";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * The attributes of the class that are of the named one.
     *
     * @param  Class_  $class
     * @param  string  $named
     * @return list<Attribute>
     */
    private static function attributesOf(Class_ $class, string $named): array
    {
        $attributes = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === $named) {
                    $attributes[] = $attribute;
                }
            }
        }

        return $attributes;
    }

    /**
     * The classes the class's #[Registers] names under states:, also through a constant of the class.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function listedBy(Class_ $class): array
    {
        $listed = [];

        foreach (self::attributesOf($class, Registers::class) as $attribute) {
            foreach ($attribute->args as $argument) {
                if ($argument->name?->toString() === 'states') {
                    $listed = [...$listed, ...self::classesIn($argument->value, $class)];
                }
            }
        }

        return $listed;
    }

    /**
     * Each class named under the node, with those of the constants of the class it names.
     *
     * @param  Node  $node
     * @param  Class_  $owner
     * @return list<string>
     */
    private static function classesIn(Node $node, Class_ $owner): array
    {
        $classes = [];

        foreach (NodeIndex::findInstanceOf($node, ClassConstFetch::class) as $fetch) {
            if (! $fetch->class instanceof Name || ! $fetch->name instanceof Identifier) {
                continue;
            }

            if ($fetch->name->toString() === 'class') {
                $classes[] = $fetch->class->toString();

                continue;
            }

            foreach (NodeIndex::findInstanceOf($owner->stmts, Const_::class) as $constant) {
                if ($constant->name->toString() === $fetch->name->toString()) {
                    $classes = [...$classes, ...self::classesIn($constant->value, $owner)];
                }
            }
        }

        return $classes;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A state that its domain does not list is never called: add it to states: of the #[Registers] of the domain.';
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
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a state its domain lists, also through a constant, is left alone, and one it leaves out is found',
                        ['tests/Fixtures/UnlistedState'],
                        [
                            "tests/Fixtures/UnlistedState/LeftOutState.php:11\tThe state Tests\\Fixtures\\UnlistedState\\LeftOutState is in no states: list of #[Registers]",
                        ],
                    ),
                ];
            }
        };
    }
}
