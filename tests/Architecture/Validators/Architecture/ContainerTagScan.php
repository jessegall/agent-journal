<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every container tag a file gives with ->tag() and every tag it collects with ->tagged(), each spelled as the
 * constant's full name (such as App\Http\TypeScriptServiceProvider::TAG) or the tag's own text.
 *
 * @extends CodeValidator<array{line: int, use: string, tag: string}>
 */
final readonly class ContainerTagScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'container-tags-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findOfTypes(
            $file->statements,
            [Node\Expr\MethodCall::class],
            self::isTagCall(...),
        ) as $call) {
            $results[] = self::resultOf($call);
        }

        return $results;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isTagCall(Node $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), ['tag', 'tagged'], true);
    }

    /**
     * @param  Node  $call
     * @return array{line: int, use: string, tag: string}
     */
    private static function resultOf(Node $call): array
    {
        assert($call instanceof MethodCall && $call->name instanceof Identifier);

        $use = $call->name->toString();
        $position = $use === 'tag' ? 1 : 0;
        $argument = $call->args[$position] ?? null;

        return [
            'line' => $call->getStartLine(),
            'use' => $use,
            'tag' => self::tagOf($argument),
        ];
    }

    /**
     * @param  mixed  $argument
     * @return string
     */
    private static function tagOf(mixed $argument): string
    {
        if (! $argument instanceof Arg) {
            return '';
        }

        $value = $argument->value;

        if ($value instanceof String_) {
            return $value->value;
        }

        if ($value instanceof ClassConstFetch && $value->class instanceof Name && $value->name instanceof Identifier) {
            return $value->class->toString().'::'.$value->name->toString();
        }

        return '';
    }

    /**
     * The tags of the domain files that core declares, as an App\ constant, or collects with tagged().
     *
     * @param  array<string, list<array{line: int, use: string, tag: string}>>  $coreFacts
     * @param  array<string, list<array{line: int, use: string, tag: string}>>  $domainFacts
     * @return list<string>
     */
    public static function faultsBetween(array $coreFacts, array $domainFacts): array
    {
        $collected = array_column(array_filter(
            array_merge([], ...array_values($coreFacts)),
            static fn (array $fact): bool => $fact['use'] === 'tagged',
        ), 'tag');
        $faults = [];

        foreach ($domainFacts as $path => $facts) {
            $file = CodeValidatorRegistry::relativePathOf($path);

            foreach ($facts as $fact) {
                $isCoreTag = str_starts_with($fact['tag'], 'App\\') || in_array($fact['tag'], $collected, true);

                if ($fact['use'] === 'tag' && $isCoreTag) {
                    $faults[] = "{$file}:{$fact['line']}\t{$fact['tag']}";
                }
            }
        }

        sort($faults);

        return $faults;
    }

    // ----------[ Tests ]----------

    /**
     * A domain never hands core its classes through a container tag: a tag core declares or collects with tagged() is a
     * way around the rule that core never reaches into a domain, so the domain registers with core's registry instead.
     * A tag a domain or core keeps to itself is fine.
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
                    new FixtureCase('a core constant and a tag core collects are listed', [
                        'tests/Fixtures/ContainerTags/Core',
                        'tests/Fixtures/ContainerTags/Domain',
                        'tests/Fixtures/ContainerTags/Domain/TaggedServiceProvider.php',
                    ], [
                        [
                            'line' => 16,
                            'use' => 'tagged',
                            'tag' => 'self::EXPORTERS',
                        ],
                        [
                            'line' => 17,
                            'use' => 'tagged',
                            'tag' => 'notes.printers',
                        ],
                        [
                            'line' => 18,
                            'use' => 'tag',
                            'tag' => 'notes.core-only',
                        ],
                        [
                            'line' => 16,
                            'use' => 'tag',
                            'tag' => 'App\Fixtures\NoteServiceProvider::EXPORTERS',
                        ],
                        [
                            'line' => 17,
                            'use' => 'tag',
                            'tag' => 'notes.printers',
                        ],
                        [
                            'line' => 18,
                            'use' => 'tag',
                            'tag' => 'shelves.labels',
                        ],
                        [
                            'line' => 19,
                            'use' => 'tagged',
                            'tag' => 'shelves.labels',
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_domain_tags_a_class_under_a_tag_core_reads(): void
            {
                $faults = self::faultsIn([base_path('app')], DomainFileReader::domainCode());

                $this->assertNoResults($faults, 'Register it with core instead of tagging it: ');
            }

            public function test_a_core_constant_and_a_tag_core_collects_are_listed(): void
            {
                $faults = self::faultsIn(
                    [base_path('tests/Fixtures/ContainerTags/Core')],
                    [base_path('tests/Fixtures/ContainerTags/Domain')],
                );

                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame([
                    'tests/Fixtures/ContainerTags/Domain/TaggedServiceProvider.php:16',
                    'tests/Fixtures/ContainerTags/Domain/TaggedServiceProvider.php:17',
                ], $locations);
            }

            /**
             * @param  list<string>  $coreFolders
             * @param  list<string>  $domainFolders
             * @return list<string>
             */
            private static function faultsIn(array $coreFolders, array $domainFolders): array
            {
                return ContainerTagScan::faultsBetween(
                    CodeValidatorRegistry::findingsInFolders(ContainerTagScan::class, $coreFolders),
                    CodeValidatorRegistry::findingsInFolders(ContainerTagScan::class, $domainFolders),
                );
            }
        };
    }
}
