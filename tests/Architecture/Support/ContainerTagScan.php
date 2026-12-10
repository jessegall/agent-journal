<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Every container tag a file gives with ->tag() and every tag it collects with ->tagged(), each spelled as the
 * constant's full name (App\Deprecated\Providers\TypeScriptServiceProvider::PROVIDER_TAG) or the tag's own text.
 *
 * @extends ArchitectureValidator<array{line: int, use: string, tag: string}>
 */
final readonly class ContainerTagScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'container-tags-1';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::find($file->statements, self::isTagCall(...)) as $call) {
            $results[] = self::resultOf($call);
        }

        return $results;
    }

    private static function isTagCall(Node $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), ['tag', 'tagged'], true);
    }

    /**
     * @return array{line: int, use: string, tag: string}
     */
    private static function resultOf(Node $call): array
    {
        assert($call instanceof MethodCall && $call->name instanceof Identifier);

        $use = $call->name->toString();
        $position = $use === 'tag' ? 1 : 0;
        $argument = $call->args[$position] ?? null;

        return ['line' => $call->getStartLine(), 'use' => $use, 'tag' => self::tagOf($argument)];
    }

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

    // ----------[ Tests ]----------

    /**
     * A domain never hands core its classes through a container tag: a tag core declares or collects with tagged() is a
     * way around the rule that core never reaches into a domain, so the domain registers with core's registry instead.
     * A tag a domain or core keeps to itself is fine.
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
                return [new FixtureCase('a core constant and a tag core collects are listed', ['tests/Deprecated/Fixtures/ContainerTags/Core', 'tests/Deprecated/Fixtures/ContainerTags/Domain', 'tests/Deprecated/Fixtures/ContainerTags/Domain/TaggedServiceProvider.php'], [['line' => 16, 'use' => 'tagged', 'tag' => 'ContainerTagScan::EXPORTERS'], ['line' => 17, 'use' => 'tagged', 'tag' => 'notes.printers'], ['line' => 18, 'use' => 'tag', 'tag' => 'notes.core-only'], ['line' => 16, 'use' => 'tag', 'tag' => 'App\Fixtures\NoteServiceProvider::EXPORTERS'], ['line' => 17, 'use' => 'tag', 'tag' => 'notes.printers'], ['line' => 18, 'use' => 'tag', 'tag' => 'shelves.labels'], ['line' => 19, 'use' => 'tagged', 'tag' => 'shelves.labels']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_domain_tags_a_class_under_a_tag_core_reads(): void
            {
                $faults = $this->faultsIn([base_path('app')], DomainFileReader::domainCode());

                $this->assertNoResults($faults, 'Register it with core instead of tagging it: ');
            }

            public function test_a_core_constant_and_a_tag_core_collects_are_listed(): void
            {
                $faults = $this->faultsIn(
                    [base_path('tests/Deprecated/Fixtures/ContainerTags/Core')],
                    [base_path('tests/Deprecated/Fixtures/ContainerTags/Domain')],
                );
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame([
                    'tests/Deprecated/Fixtures/ContainerTags/Domain/TaggedServiceProvider.php:16',
                    'tests/Deprecated/Fixtures/ContainerTags/Domain/TaggedServiceProvider.php:17',
                ], $locations);
            }

            /**
             * The tags of the domain folders that core declares (an App\ constant) or collects with tagged().
             *
             * @param  list<string>  $coreFolders
             * @param  list<string>  $domainFolders
             * @return list<string>
             */
            private function faultsIn(array $coreFolders, array $domainFolders): array
            {
                $collectedByCore = $this->tagsCollectedIn($coreFolders);
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(ContainerTagScan::class, $domainFolders) as $path => $results) {
                    $file = str_replace(base_path().'/', '', $path);

                    foreach ($results as $result) {
                        $isCoreTag = str_starts_with($result['tag'], 'App\\') || in_array($result['tag'], $collectedByCore, true);

                        if ($result['use'] === 'tag' && $isCoreTag) {
                            $faults[] = "{$file}:{$result['line']}\t{$result['tag']}";
                        }
                    }
                }

                sort($faults);

                return $faults;
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function tagsCollectedIn(array $folders): array
            {
                $tags = [];

                foreach (ArchitectureTester::findingsInFolders(ContainerTagScan::class, $folders) as $results) {
                    foreach ($results as $result) {
                        if ($result['use'] === 'tagged') {
                            $tags[] = $result['tag'];
                        }
                    }
                }

                return $tags;
            }
        };
    }
}
