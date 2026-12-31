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
        $properties = NodeIndex::findOfTypes($file->statements, [Node\Stmt\Property::class], fn (Node $node) => $node instanceof Node\Stmt\Property
            && self::isStatus($node->type)
            && array_any($node->props, fn (Node\PropertyItem $item) => $item->name->toString() === 'state'));

        $parameters = NodeIndex::findOfTypes($file->statements, [Node\Param::class], fn (Node $node) => $node instanceof Node\Param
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

    /**
     * The files among those found where a status is the one called $state, fixtures of this rule left out.
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    public static function namedIn(array $files): array
    {
        return array_values(array_filter(
            $files,
            static fn (string $path): bool => ! str_contains($path, 'Fixtures/Architecture/Statuses')
                && self::regexMatch('/Status(\|null)? \$state\b/', (string) file_get_contents($path)) === 1,
        ));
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

            private const string HOW_TO_FIX = 'Name the value status, with every reader.';

            public function test_no_status_is_named_state(): void
            {
                $folders = [
                    app_path(),
                    base_path('tests'),
                    ...DomainFileReader::domainCode(),
                    ...self::domainTestFolders(),
                ];

                $named = CodeValidatorRegistry::findings(StatusNamedStateScan::class, $folders);

                $this->assertNoResults(StatusNamedStateScan::namedIn($named), self::HOW_TO_FIX);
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
        };
    }
}
