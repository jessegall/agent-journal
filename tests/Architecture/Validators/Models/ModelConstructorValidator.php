<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every Eloquent model makes its new rows through one static create (or createFor...): a public static that saves one
 * new row under another name is a fault, "line<TAB>Model::method". A find-or-create, a method writing several rows or
 * changing a locked one is no constructor and keeps its name.
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelConstructorValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'model-constructors:1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $class) {
            foreach ($class->getMethods() as $method) {
                $start = $method->getStartFilePos();
                $body = substr($file->code, $start, $method->getEndFilePos() - $start + 1);

                $makesRecord = self::regexMatch(ModelClassReader::ITEM_SAVES_NEW, $body) === 1
                    && self::regexMatch(ModelClassReader::ITEM_NOT_ONE_NEW, $body) === 0;

                $isNamedCreate = str_starts_with($method->name->toString(), 'create');

                if ($method->isStatic() && $method->isPublic() && $makesRecord && ! $isNamedCreate) {
                    $faults[] = "{$method->getStartLine()}\t{$class->name}::{$method->name}";
                }
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Name each model constructor create.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('a static method that saves one new row under another name is found', ['tests/Fixtures/ModelConstructorValidator/Planet.php'], ["11\tPlanet::make"]),
                    new FixtureCase('a create, a find-or-make and an instance method are kept', ['tests/Fixtures/ModelConstructorValidator/Star.php'], []),
                ];
            }
        };
    }
}
