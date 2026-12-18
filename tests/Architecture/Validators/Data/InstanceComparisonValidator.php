<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Data\JournalResource;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\InstanceComparisonReader;
use Tests\Architecture\Support\MethodTypeReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\InstanceComparisonWriter;

/**
 * Finds two values of one class that other code compares through one property or method of both, where the class says
 * itself whether another one is equal to it. A model and its Resource stand for a record and are left out.
 *
 * @extends CodeValidator<string>
 */
final readonly class InstanceComparisonValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'instance-comparisons:1';
    }

    /**
     * The code of the app and the domains.
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            ...self::domainCode(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/InstanceComparisonReader.php'),
            base_path('tests/Architecture/Support/MethodTypeReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (! ParsedFile::isLoadable($name)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                $types = new MethodTypeReader($name, $method);

                foreach (InstanceComparisonReader::comparisonsIn($method->stmts ?? [], $types->typeOf(...)) as $found) {
                    if (self::isComparedOutside($found['class'], $name)) {
                        $faults[] = "{$found['comparison']->getStartLine()}\ttwo {$found['class']} are compared by hand";
                    }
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
        return 'Ask the value itself: its class is an InstanceComparator with equals(), or has a question of its own where '
            .'only a part of it counts: php tools/refactor instance-comparisons --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new InstanceComparisonWriter();
    }

    /**
     * Whether the class is one whose values say themselves what equals them, and not the class that compares them.
     */
    private static function isComparedOutside(string $class, string $comparing): bool
    {
        $isRecord = ! ParsedFile::isLoadable($class)
            || ParsedFile::extendsType($class, Model::class)
            || ParsedFile::extendsType($class, JournalResource::class);

        return ! $isRecord && ! ParsedFile::matchesType($comparing, $class);
    }

    // ----------[ Tests ]----------

    /**
     * A comparison of two values by one property or method is found; one the class makes itself, or of two classes, is
     * not.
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
                        'two values of one class compared by a property or a method are found, the class that compares itself and two classes are not',
                        [
                            'tests/Fixtures/InstanceComparisons/Lamp.php',
                            'tests/Fixtures/InstanceComparisons/Desk.php',
                        ],
                        [
                            "19\ttwo Tests\\Fixtures\\InstanceComparisons\\Lamp are compared by hand",
                            "27\ttwo Tests\\Fixtures\\InstanceComparisons\\Lamp are compared by hand",
                        ],
                    ),
                ];
            }
        };
    }
}
