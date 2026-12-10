<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Finds a value typed a *Status enum and named state, as a property, a parameter or a property of a constructor: the
 * file is its finding.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class StatusNamedStateScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'status-named-state-1';
    }

    public function collect(ParsedFile $file): array
    {
        return self::namesStatusState($file) ? [$file->path] : [];
    }

    private static function namesStatusState(ParsedFile $file): bool
    {
        $properties = NodeIndex::find($file->statements, fn (Node $node) => $node instanceof Node\Stmt\Property
            && self::isStatus($node->type)
            && array_any($node->props, fn (Node\PropertyItem $item) => $item->name->toString() === 'state'));
        $parameters = NodeIndex::find($file->statements, fn (Node $node) => $node instanceof Node\Param
            && $node->var instanceof Node\Expr\Variable
            && $node->var->name === 'state'
            && self::isStatus($node->type));

        return $properties !== [] || $parameters !== [];
    }

    private static function isStatus(Node|null $type = null): bool
    {
        return match (true) {
            $type instanceof Node\NullableType => self::isStatus($type->type),
            $type instanceof Node\UnionType => array_any($type->types, self::isStatus(...)),
            $type instanceof Node\Name => str_ends_with($type->getLast(), 'Status'),
            default => false,
        };
    }

    // ----------[ Tests ]----------

    /**
     * A value whose type is a *Status enum is named status, never state, as a property, a parameter or a property of a
     * constructor.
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
                return [new FixtureCase('no status is named state', ['tests/Deprecated/Fixtures/Architecture/Statuses'], ['tests/Deprecated/Fixtures/Architecture/Statuses/StatusNamedState.php']), new FixtureCase('a status named state is caught', ['tests/Deprecated/Fixtures/Architecture/Statuses/StatusNamedState.php', 'tests/Deprecated/Fixtures/Architecture/Statuses'], ['tests/Deprecated/Fixtures/Architecture/Statuses/StatusNamedState.php'])];
            }

            private const string STATUS_STATE = '/Status(\|null)? \$state\b/';

            private const string FIXTURE_FOLDER = 'Deprecated/Fixtures/Architecture/Statuses';

            private const string HOW_TO_FIX = 'Name the value status, with every reader.';

            public function test_no_status_is_named_state(): void
            {
                $folders = [app_path(), base_path('tests'), ...DomainFileReader::domainCode(), ...self::domainTestFolders()];
                $files = array_filter(DomainFileReader::in($folders), self::isJudged(...));
                $named = ArchitectureTester::findings(StatusNamedStateScan::class, array_values($files));

                $this->assertNoResults($named, self::HOW_TO_FIX);
            }

            public function test_a_status_named_state_is_caught(): void
            {
                $fixture = ParsedFile::fromPath(base_path('tests/Deprecated/Fixtures/Architecture/Statuses/StatusNamedState.php'));

                $this->assertNotSame([], new StatusNamedStateScan()->collect($fixture));
            }

            /**
             * @return list<string>
             */
            private static function domainTestFolders(): array
            {
                return DomainFileReader::domainFolders('tests');
            }

            /**
             * Whether the file is judged: one whose text types a status named state, but the fixture that does so on purpose.
             */
            private static function isJudged(string $path): bool
            {
                $isFixture = str_contains($path, self::FIXTURE_FOLDER);

                return ! $isFixture && preg_match(self::STATUS_STATE, (string) file_get_contents($path)) === 1;
            }
        };
    }
}
