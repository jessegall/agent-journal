<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model method throws only when its name starts with assert: a check a model makes lives in an assert method. Each
 * fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelThrowValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-throws:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return array_merge([], ...array_map(self::throwFaultsOf(...), ModelClassReader::in($file)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Move each check a model makes into an assert method.';
    }

    /**
     * @param  Class_  $model
     * @return list<string>
     */
    private static function throwFaultsOf(Class_ $model): array
    {
        $faults = [];

        foreach ($model->getMethods() as $method) {
            if (str_starts_with($method->name->toString(), 'assert')) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Throw_::class) as $throw) {
                if (self::isInCatch($throw)) {
                    continue;
                }

                $faults[] = "{$throw->getStartLine()}\tmethod {$method->name} throws; move the check into an assert method";
            }
        }

        return $faults;
    }

    /**
     * Whether the throw says what a caught failure means, such as the refusal of a row the database holds unique; that
     * is known only once the write was tried, so no assert can check it first.
     */
    private static function isInCatch(Throw_ $throw): bool
    {
        for ($node = $throw; $node instanceof Node; $node = $node->getAttribute('parent')) {
            if ($node instanceof Catch_) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A model throws only inside a method named assert<What>, which its other methods call.
     * ModelThrowValidator lists every throw in a model method of another name.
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
                    new FixtureCase('every model throws only from an assert method', ['tests/Fixtures/ModelThrows/ThrowsOutsideAnAssert.php'], [
                        '20	method close throws; move the check into an assert method',
                    ]),
                    new FixtureCase('a throw outside an assert method is listed', ['tests/Fixtures/ModelThrows/ThrowsOutsideAnAssert.php'], [
                        '20	method close throws; move the check into an assert method',
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Move each throw into an assert method under Asserts: ';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/ModelThrows/ThrowsOutsideAnAssert.php';

            public function test_every_model_throws_only_from_an_assert_method(): void
            {
                $output = $this->validateOutput(...self::modelPaths());

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_a_throw_outside_an_assert_method_is_listed(): void
            {
                $this->assertStringContainsString(self::FIXTURE.':20', $this->validateOutput(self::FIXTURE));
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                return self::validatorFaults(ModelThrowValidator::class, ...$paths);
            }
        };
    }
}
