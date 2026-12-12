<?php

declare(strict_types=1);

namespace Tests\Fixtures\PureValidators;

use Tests\Architecture\Engine\CodeValidatorTestCase;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @extends CodeValidator<mixed>
 */
final readonly class PureValidator extends CodeValidator
{
    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $isModel = ParsedFile::matchesType('App\\Models\\Agent', 'Illuminate\\Database\\Eloquent\\Model');

        return [count($classes), $isModel, str_starts_with($file->path, '/'), $file->classNames()];
    }

    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
