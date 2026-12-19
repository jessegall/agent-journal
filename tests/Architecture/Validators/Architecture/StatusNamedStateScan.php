<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a value typed a *Status enum and named state, as a property, a parameter or a property of a constructor: the
 * file is its finding.
 *
 * @extends CodeValidator<string>
 */
final readonly class StatusNamedStateScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'status-named-state-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::namesStatusState($file)) {
            return [$file->path];
        }

        return [];
    }

    /**
     * @param  ParsedFile  $file
     * @return bool
     */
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

    /**
     * @param  Node|null  $type
     * @return bool
     */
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
                    new FixtureCase('no status is named state', ['tests/Fixtures/Architecture/Statuses'], [
                        'tests/Fixtures/Architecture/Statuses/StatusNamedState.php',
                    ]),
                    new FixtureCase('a status named state is caught', [
                        'tests/Fixtures/Architecture/Statuses/StatusNamedState.php',
                        'tests/Fixtures/Architecture/Statuses',
                    ], ['tests/Fixtures/Architecture/Statuses/StatusNamedState.php']),
                ];
            }

            /**
             * The status state.
             */
            private const string STATUS_STATE = '/Status(\|null)? \$state\b/';

            /**
             * The fixture folder.
             */
            private const string FIXTURE_FOLDER = 'Fixtures/Architecture/Statuses';

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Name the value status, with every reader.';

            public function test_no_status_is_named_state(): void
            {
                $folders = [
                    app_path(),
                    base_path('tests'),
                    ...DomainFileReader::domainCode(),
                    ...self::domainTestFolders(),
                ];

                $files = array_filter(DomainFileReader::in($folders), self::isJudged(...));
                $named = CodeValidatorRegistry::findings(StatusNamedStateScan::class, array_values($files));

                $this->assertNoResults($named, self::HOW_TO_FIX);
            }

            public function test_a_status_named_state_is_caught(): void
            {
                $fixture = ParsedFile::fromPath(base_path('tests/Fixtures/Architecture/Statuses/StatusNamedState.php'));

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
