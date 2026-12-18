<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\LooseValueReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\LooseValueMover;

/**
 * A model's public method that takes a loose value, such as a number from the config, before its Data: the records come
 * first, then the Data, then the loose values. A static constructor takes no loose value at all, which
 * ModelConstructorArgumentValidator checks. Each fault is "line<TAB>Model::method".
 *
 * @extends CodeValidator<string>
 */
final readonly class LooseValueOrderValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'loose-value-order:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::unorderedIn($file->statements, ParsedFile::extendsType(...)) as [$model, $method]) {
            $faults[] = "{$method->getStartLine()}\t{$model->name}::{$method->name}";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A model\'s method takes its records first, then its Data, then its loose values: '
            .'php tools/refactor loose-values-after-data --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new LooseValueMover();
    }

    /**
     * Each public method of a model with a loose value before its Data, and the right order of its parameters, by their
     * places now.
     *
     * @param  array<Node>  $statements
     * @param  Closure(string, class-string): bool  $isBelow  whether a type stands below another
     * @return list<array{Class_, ClassMethod, list<int>}>
     */
    public static function unorderedIn(array $statements, Closure $isBelow): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            if ($class->namespacedName === null || ! $isBelow($class->namespacedName->toString(), Model::class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                $order = self::orderOf($method, $isBelow);

                if ($method->isPublic() && ! $method->isStatic() && $order !== array_keys($method->params)) {
                    $found[] = [
                        $class,
                        $method,
                        $order,
                    ];
                }
            }
        }

        return $found;
    }

    /**
     * The right order of the method's parameters, by their places now: the loose values before its Data move to just
     * after it. A method without a Data keeps its order.
     *
     * @param  ClassMethod  $method
     * @param  Closure(string, class-string): bool  $isBelow
     * @return list<int>
     */
    private static function orderOf(ClassMethod $method, Closure $isBelow): array
    {
        $parameters = array_values($method->params);
        $positions = array_keys($parameters);
        $data = array_find_key($parameters, static fn (Node\Param $parameter): bool => LooseValueReader::isData($parameter, $isBelow));

        if ($data === null) {
            return $positions;
        }

        $before = array_slice($positions, 0, $data);
        $loose = array_filter($before, static fn (int $position): bool => LooseValueReader::isLooseValue($parameters[$position], $isBelow));

        return [
            ...array_diff($before, $loose),
            $data,
            ...$loose,
            ...array_slice($positions, $data + 1),
        ];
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
                        'a loose value before the Data is found; one after it, one without a Data, a record before it, a '
                            .'scope, a static constructor and a class that is no model are not',
                        [
                            'tests/Fixtures/LooseValueOrder',
                        ],
                        [
                            "16\tLamp::dim",
                        ],
                    ),
                ];
            }
        };
    }
}
