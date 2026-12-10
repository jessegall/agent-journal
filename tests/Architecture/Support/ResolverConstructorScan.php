<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\ResolverConstructors;

/**
 * Whether a file's constructor is written as ResolverConstructorFormat writes it: one finding for a file the
 * format would change.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ResolverConstructorScan extends ArchitectureValidator
{
    public const string FINDING = 'the constructor is not formatted';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'resolver-constructors';
    }

    public function codeFiles(): array
    {
        return [__DIR__.'/ResolverConstructorFormat.php', __DIR__.'/BoundIdScopeLayout.php'];
    }

    public function collect(ParsedFile $file): array
    {
        return ResolverConstructorFormat::formatted($file) === $file->code ? [] : [self::FINDING];
    }

    /**
     * The tool that fixes what the rule finds.
     */
    public function fixingTool(): RefactorTool|null
    {
        return new ResolverConstructors();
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
                return [new FixtureCase('an unformatted constructor is found and a formatted one is not', ['tests/Fixtures/ResolverConstructors'], ['the constructor is not formatted', 'the constructor is not formatted', 'the constructor is not formatted', 'the constructor is not formatted'], leftAfterTool: []), new FixtureCase('every constructor that injects resolvers is formatted', ['tests/Fixtures/ResolverConstructors'], ['the constructor is not formatted', 'the constructor is not formatted', 'the constructor is not formatted', 'the constructor is not formatted'])];
            }
        };
    }
}
