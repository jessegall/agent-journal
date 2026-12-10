<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelAccessors;
use Tests\Architecture\Support\ModelClasses;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Tools\ModelAnswersToAccessors;

/**
 * A model answer that takes nothing, changes nothing and answers more than yes or no is a Laravel accessor, and an
 * accessor writes, dispatches, runs and reads no rows. Each fault is "line<TAB>fault".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ModelAccessorValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'model-accessors:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClasses::in($file) as $model) {
            $class = ModelAccessors::classNameOf($model);

            array_push($faults, ...ModelAccessors::accessorFaultsOf($file->code, $class, $model));
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Make the answer an accessor: php tools/refactor model-answers-to-accessors --apply.';
    }

    // ----------[ Tests ]----------

    /**
     * A model answer that takes nothing, changes nothing and answers more than yes or no is a Laravel accessor, and an
     * accessor writes, dispatches, runs and reads no rows. ModelAccessorValidator lists every fault, and
     * php tools/refactor model-answers-to-accessors rewrites the answers.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('every parameterless model reply is an accessor and no accessor has a side effect', ['tests/Deprecated/Fixtures/ModelAccessors/ReplyAndAccessor.php'], ['32	answer heading takes nothing and gives a string, int, float, enum or object, so it is an accessor', '53	answer titleWords takes nothing and gives a string, int, float, enum or object, so it is an accessor', '63	accessor savedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '83	accessor checkedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '97	accessor shoutedTitle calls withoutObjectCaching, which App\Deprecated\Models\Support\Accessor already does', '105	accessor plainTitle is built with Laravel\'s Attribute: build it with App\Deprecated\Models\Support\Accessor']), new FixtureCase('replies that belong in an accessor and accessors with side effects or laravels attribute are flagged', ['tests/Deprecated/Fixtures/ModelAccessors/ReplyAndAccessor.php'], ['32	answer heading takes nothing and gives a string, int, float, enum or object, so it is an accessor', '53	answer titleWords takes nothing and gives a string, int, float, enum or object, so it is an accessor', '63	accessor savedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '83	accessor checkedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '97	accessor shoutedTitle calls withoutObjectCaching, which App\Deprecated\Models\Support\Accessor already does', '105	accessor plainTitle is built with Laravel\'s Attribute: build it with App\Deprecated\Models\Support\Accessor']), new FixtureCase('the tool rewrites the replies and leaves only the accessors it cannot judge', ['tests/Deprecated/Fixtures/ModelAccessors/ReplyAndAccessor.php'], ['32	answer heading takes nothing and gives a string, int, float, enum or object, so it is an accessor', '53	answer titleWords takes nothing and gives a string, int, float, enum or object, so it is an accessor', '63	accessor savedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '83	accessor checkedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '97	accessor shoutedTitle calls withoutObjectCaching, which App\Deprecated\Models\Support\Accessor already does', '105	accessor plainTitle is built with Laravel\'s Attribute: build it with App\Deprecated\Models\Support\Accessor'])];
            }

            private const string FIXTURE = 'tests/Deprecated/Fixtures/ModelAccessors/ReplyAndAccessor.php';

            private const string HOW_TO_FIX = 'Rewrite these with php tools/refactor model-answers-to-accessors --apply: ';

            public function test_every_parameterless_model_reply_is_an_accessor_and_no_accessor_has_a_side_effect(): void
            {
                $output = $this->validateOutput(...self::modelPaths());

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_replies_that_belong_in_an_accessor_and_accessors_with_side_effects_or_laravels_attribute_are_flagged(): void
            {
                preg_match_all('/\t(?:answer|accessor) (\w+)/', $this->validateOutput(self::FIXTURE), $flagged);

                $this->assertSame(['heading', 'titleWords', 'savedTitle', 'checkedTitle', 'shoutedTitle', 'plainTitle'], $flagged[1]);
            }

            public function test_the_tool_rewrites_the_replies_and_leaves_only_the_accessors_it_cannot_judge(): void
            {
                $tool = ModelAnswersToAccessors::fromArguments([]);
                $lines = implode("\n", self::findingsAfterTool($tool, ModelAccessorValidator::class, [self::FIXTURE]));
                preg_match_all('/\taccessor (\w+)/', $lines, $flagged);

                $this->assertSame(['savedTitle', 'checkedTitle', 'shoutedTitle', 'plainTitle'], $flagged[1]);
                $this->assertStringNotContainsString("\tanswer ", $lines);
            }

            private function validateOutput(string ...$paths): string
            {
                return self::validatorFaults(ModelAccessorValidator::class, ...$paths);
            }
        };
    }
}
