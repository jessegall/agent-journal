<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ParsedTreeCache;

/**
 * Where a file makes a PHP parser of its own, as "<path>:<line>", so a tree is made only by ParsedTreeCache.
 *
 * @extends CodeValidator<string>
 */
final readonly class ParserMakingScan extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'parser-making-1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $makings = NodeIndex::find(
            $file->statements,
            fn ($node) => $node instanceof New_ && $node->class instanceof Name
                && $node->class->toString() === 'PhpParser\\ParserFactory',
        );

        return array_map(fn (Node $making) => "{$file->path}:{$making->getStartLine()}", $makings);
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
                return [new FixtureCase('no test or refactoring tool makes a parser alone', ['tests/Fixtures/ArchitectureCodeReads/RawReadingTest.php'], ['tests/Fixtures/ArchitectureCodeReads/RawReadingTest.php:17'])];
            }
        };
    }
}
