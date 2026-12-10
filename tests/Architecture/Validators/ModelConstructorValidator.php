<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\ModelClasses;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every Eloquent model makes its new rows through one static create (or createFor...): a public static that saves one
 * new row under another name is a fault, "line<TAB>Model::method". A find-or-create, a method writing several rows or
 * changing a locked one is no constructor and keeps its name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ModelConstructorValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'model-constructors:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClasses::in($file) as $class) {
            foreach ($class->getMethods() as $method) {
                $start = $method->getStartFilePos();
                $body = substr($file->code, $start, $method->getEndFilePos() - $start + 1);
                $makesRecord = self::regexMatch(ModelClasses::ROW_SAVES_NEW, $body) === 1
                    && self::regexMatch(ModelClasses::ROW_NOT_ONE_NEW, $body) === 0;
                $isNamedCreate = str_starts_with($method->name->toString(), 'create');

                if ($method->isStatic() && $method->isPublic() && $makesRecord && ! $isNamedCreate) {
                    $faults[] = "{$method->getStartLine()}\t{$class->name}::{$method->name}";
                }
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Name each model constructor create.';
    }
}
