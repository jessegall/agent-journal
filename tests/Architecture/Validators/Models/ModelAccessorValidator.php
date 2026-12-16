<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelAccessorReader;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model's accessor, built with Laravel's Attribute, writes, dispatches, runs and reads no rows, and gives a plain
 * value. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelAccessorValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'model-accessors:2';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $model) {
            $class = ModelAccessorReader::classNameOf($model);

            array_push($faults, ...ModelAccessorReader::accessorFaultsOf($file->code, $class, $model));
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Make an accessor with a side effect, a read of rows or a yes or no answer a plain method.';
    }

    // ----------[ Tests ]----------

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
                    new FixtureCase('an accessor with a side effect is flagged', ['tests/Fixtures/ModelAccessors/ReplyAndAccessor.php'], [
                        '63	accessor savedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method',
                        '83	accessor checkedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method',
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Make these plain methods: ';

            public function test_no_model_accessor_has_a_side_effect_or_reads_rows(): void
            {
                $output = $this->validateOutput(...self::modelPaths());

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                return self::validatorFaults(ModelAccessorValidator::class, ...$paths);
            }
        };
    }
}
