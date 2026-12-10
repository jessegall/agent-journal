<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every refusal a route renders carries a refusal code, so a caller can act on it without reading the message: a class
 * that uses RendersRefusal implements CodedRefusal. Each fault is the class name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class CodedRefusalValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'coded-refusal:1';
    }

    public function paths(): array
    {
        return array_map(base_path(...), ['app', 'domain']);
    }

    public function collect(ParsedFile $file): array
    {
        $isDomainOutsideCode = self::regexMatch('#/domain/[^/]+/(?!src/)#', $file->path) === 1;
        $names = $file->classNames();

        if ($isDomainOutsideCode || $names === [] || ! ParsedFile::isExistingClass($names[0])) {
            return [];
        }

        $traits = array_map(fn ($trait) => $trait->name(), ParsedFile::reflectionOf($names[0])->traits());
        $rendersRefusal = in_array(RendersRefusal::class, $traits, true);

        if ($rendersRefusal && ! ParsedFile::extendsType($names[0], CodedRefusal::class)) {
            return [$names[0]];
        }

        return [];
    }

    public function message(): string
    {
        return 'Make each refusal that renders itself implement CodedRefusal.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a refusal without a code is found', ['tests/Deprecated/Fixtures/Architecture/Refusals'], ['Tests\Fixtures\Architecture\Refusals\UncodedRefusal'])];
            }
        };
    }
}
