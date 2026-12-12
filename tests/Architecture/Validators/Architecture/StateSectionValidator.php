<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\StateSectionReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\StateSectionSorter;

/**
 * An actor state's methods sit in their sections: the constructor and its own methods unmarked, then Lifecycle, Hooks,
 * Events and Internals, each under its divider.
 *
 * @extends CodeValidator<string>
 */
final readonly class StateSectionValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'state-sections:1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (StateSectionReader::isState($class)) {
                array_push($faults, ...StateSectionReader::faultsOf($class));
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Sort the state\'s methods into their sections. Fix them all with php tools/refactor state-sections --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new StateSectionSorter();
    }

    // ----------[ Tests ]----------

    /**
     * A hook among the internals and an event handler above the hooks are found; a state in order passes.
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
                        'a hook among the internals and an event handler above the hooks are found',
                        ['tests/Fixtures/StateSections/ShelfState.php'],
                        [
                            "35\tonToolRequested() stands below a later section",
                            "46\tonStopRequested() belongs in Hooks",
                        ],
                    ),
                ];
            }
        };
    }
}
