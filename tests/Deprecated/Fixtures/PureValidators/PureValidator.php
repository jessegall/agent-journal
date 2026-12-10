<?php

declare(strict_types=1);

namespace Tests\Fixtures\PureValidators;

use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * @extends ArchitectureValidator<mixed>
 */
final readonly class PureValidator extends ArchitectureValidator
{
    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $isModel = ParsedFile::matchesType('App\\Models\\Agent', 'Illuminate\\Database\\Eloquent\\Model');

        return [count($classes), $isModel, str_starts_with($file->path, '/'), $file->classNames()];
    }

    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
