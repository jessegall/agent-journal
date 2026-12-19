<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Modifiers;
use PhpParser\Node\Stmt\TraitUseAdaptation\Alias;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\LinkAssignmentWriter;

/**
 * A model method that only links a record, saves and raises its event is the model's own assign<Link>, which calls the one
 * of its trait, and the trait's version of a method a class overrides is taken in as private under the same name after two
 * underscores. Each fault is "line<TAB>Class method is assign<Link>" or "line<TAB>method as private __method".
 *
 * @extends CodeValidator<string>
 */
final readonly class LinkAssignmentValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'link-assignments:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $class) {
            foreach (LinkAssignmentWriter::linksSetBy($class) as $method => $link) {
                $line = $class->getMethod($method)?->getStartLine();

                $faults[] = "{$line}\t{$class->name} {$method} is assign{$link}";
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Alias::class) as $alias) {
            $name = LinkAssignmentWriter::TRAIT_VERSION.$alias->method->toString();
            $isNamed = $alias->newModifier === Modifiers::PRIVATE && $alias->newName?->toString() === $name;

            if (! $isNamed) {
                $faults[] = "{$alias->getStartLine()}\t{$alias->method} as private {$name}";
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
        return 'A model method that only links a record and raises its event overrides assign<Link> and calls the one of its '
            .'trait, taken in as private __assign<Link>: php tools/refactor link-assignments --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new LinkAssignmentWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a link set under another name and an alias that does not say it is the trait\'s are found',
                        ['tests/Fixtures/LinkAssignments'],
                        ["23\tLamp moveTo is assignRoom", "17\tassignShelf as private __assignShelf"],
                        ["17\tassignShelf as private __assignShelf"],
                    ),
                ];
            }
        };
    }
}
