<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\ModelAccessors;
use Tests\Architecture\Support\ModelClasses;
use Tests\Support\ScanCache\ParsedFile;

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
}
