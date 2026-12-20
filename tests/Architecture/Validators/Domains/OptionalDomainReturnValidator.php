<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A class marked for an optional domain whose handle method gives something back: the bus leaves it out while that
 * domain is off, so no caller may depend on its answer. A tool may: no agent is offered one that is left out. Each fault is "location<TAB>Class::handle()".
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionalDomainReturnValidator extends CodeValidator
{
    /**
     * The mark.
     */
    private const string MARK = 'RequiresOptionalDomain';

    /**
     * The method.
     */
    private const string METHOD = 'handle';

    /**
     * How the name of every MCP tool ends.
     */
    private const string TOOL = 'Tool';

    /**
     * The nothing.
     */
    private const string NOTHING = 'void';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'optional-domain-returns:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod(self::METHOD);
            $isFault = $handle instanceof ClassMethod && self::isMarked($class) && ! self::returnsNothing($handle);

            if ($isFault) {
                $faults[] = "{$file->path}:{$handle->getStartLine()}\t{$class->name}::handle()";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        return array_merge(...array_values($facts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A class for an optional domain returns nothing from handle(): declare it void, as nobody may wait on an answer from a domain that can be off.';
    }

    /**
     * Whether the class is marked for an optional domain, and is no tool.
     */
    private static function isMarked(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            if (array_any($group->attrs, self::isMark(...)) && ! str_ends_with((string) $class->name, self::TOOL)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the attribute is the optional domain mark.
     */
    private static function isMark(Attribute $attribute): bool
    {
        return $attribute->name->getLast() === self::MARK;
    }

    /**
     * Whether the method is declared to return nothing.
     */
    private static function returnsNothing(ClassMethod $method): bool
    {
        $type = $method->returnType;

        return $type instanceof Identifier && $type->toLowerString() === self::NOTHING;
    }

    // ----------[ Tests ]----------

    /**
     * A marked class whose handle returns a value is found; a tool, a marked one returning void and an unmarked one are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/OptionalDomainReturns/ShelfJobs.php';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a class for an optional domain whose handle returns a value is found',
                        [self::FIXTURE],
                        [self::FIXTURE.":18\tCountShelf::handle()"],
                    ),
                ];
            }
        };
    }
}
