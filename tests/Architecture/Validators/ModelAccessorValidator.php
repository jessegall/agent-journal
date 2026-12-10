<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\ModelAccessors;
use Tests\Architecture\Support\ModelClasses;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * A model answer that takes nothing, changes nothing and answers more than yes or no is a Laravel accessor, and an
 * accessor writes, dispatches, runs and reads no rows. Each fault is "line<TAB>fault".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ModelAccessorValidator extends ArchitectureValidator
{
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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('every parameterless model reply is an accessor and no accessor has a side effect', ['tests/Fixtures/ModelAccessors/ReplyAndAccessor.php'], ['32	answer heading takes nothing and gives a string, int, float, enum or object, so it is an accessor', '53	answer titleWords takes nothing and gives a string, int, float, enum or object, so it is an accessor', '63	accessor savedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '83	accessor checkedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '97	accessor shoutedTitle calls withoutObjectCaching, which App\Models\Support\Accessor already does', '105	accessor plainTitle is built with Laravel\'s Attribute: build it with App\Models\Support\Accessor']), new FixtureCase('replies that belong in an accessor and accessors with side effects or laravels attribute are flagged', ['tests/Fixtures/ModelAccessors/ReplyAndAccessor.php'], ['32	answer heading takes nothing and gives a string, int, float, enum or object, so it is an accessor', '53	answer titleWords takes nothing and gives a string, int, float, enum or object, so it is an accessor', '63	accessor savedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '83	accessor checkedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '97	accessor shoutedTitle calls withoutObjectCaching, which App\Models\Support\Accessor already does', '105	accessor plainTitle is built with Laravel\'s Attribute: build it with App\Models\Support\Accessor']), new FixtureCase('the tool rewrites the replies and leaves only the accessors it cannot judge', ['tests/Fixtures/ModelAccessors/ReplyAndAccessor.php'], ['32	answer heading takes nothing and gives a string, int, float, enum or object, so it is an accessor', '53	answer titleWords takes nothing and gives a string, int, float, enum or object, so it is an accessor', '63	accessor savedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '83	accessor checkedTitle has a side effect: it writes, throws, asserts, dispatches or runs something, so make it a plain method', '97	accessor shoutedTitle calls withoutObjectCaching, which App\Models\Support\Accessor already does', '105	accessor plainTitle is built with Laravel\'s Attribute: build it with App\Models\Support\Accessor'])];
    }
}
