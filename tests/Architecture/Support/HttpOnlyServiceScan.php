<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * What one file declares and names, for finding a service only HTTP code uses: each concrete class with whether it
 * is HTTP code and which of its methods return an HTTP response, and each class the file's code names.
 *
 * @extends ArchitectureValidator<array{kind: string, class: string, line: int, isHttp: bool, returnsResponse: bool, contracts: list<string>, isWiring: bool}>
 */
final readonly class HttpOnlyServiceScan extends ArchitectureValidator
{
    private const string RESPONSES = '#^(Illuminate\\\\Http(?!\\\\Client)|Symfony\\\\Component\\\\HttpFoundation|Inertia)\\\\#';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'http-only-services-3';
    }

    public function collect(ParsedFile $file): array
    {
        $namespace = NodeIndex::findFirstInstanceOf($file->statements, Namespace_::class);
        $isHttp = $namespace?->name !== null && in_array('Http', $namespace->name->getParts(), true);
        $results = [];

        foreach (NodeIndex::find($file->statements, self::isDeclaration(...)) as $class) {
            assert($class instanceof Class_ || $class instanceof Interface_);
            $name = $class->namespacedName ?? null;

            if ($name === null) {
                continue;
            }

            $results[] = [
                'kind' => $class instanceof Interface_ ? 'interface' : 'class',
                'class' => $name->toString(),
                'line' => $class->getStartLine(),
                'isHttp' => $isHttp,
                'returnsResponse' => array_any($class->getMethods(), self::returnsResponse(...)),
                'contracts' => $class instanceof Class_ ? array_values(array_map(fn (Name $name) => $name->toString(), $class->implements)) : [],
                'isWiring' => false,
            ];
        }

        foreach (NodeIndex::find($file->statements, self::isNamedClass(...)) as $name) {
            assert($name instanceof Name);
            $results[] = [
                'kind' => 'names',
                'class' => $name->toString(),
                'line' => $name->getStartLine(),
                'isHttp' => $isHttp,
                'returnsResponse' => false,
                'contracts' => [],
                'isWiring' => self::isBinding($name),
            ];
        }

        return $results;
    }

    private static function isNamedClass(Node $node): bool
    {
        if (! $node instanceof Name) {
            return false;
        }

        $parent = $node->getAttribute('parent');

        return ! $parent instanceof Namespace_ && ! $parent instanceof UseItem
            && ! ($parent instanceof Class_ && in_array($node, $parent->implements, true));
    }

    private static function isDeclaration(Node $node): bool
    {
        return $node instanceof Interface_ || ($node instanceof Class_ && ! $node->isAbstract());
    }

    private static function isBinding(Name $name): bool
    {
        $reference = $name->getAttribute('parent');
        $argument = $reference instanceof ClassConstFetch ? $reference->getAttribute('parent') : null;
        $call = $argument instanceof Arg ? $argument->getAttribute('parent') : null;

        return $call instanceof MethodCall
            && $call->var instanceof PropertyFetch
            && $call->var->name instanceof Identifier
            && $call->var->name->toString() === 'app'
            && $call->name instanceof Identifier
            && in_array($call->name->toString(), ['bind', 'bindIf', 'singleton', 'singletonIf', 'scoped', 'scopedIf', 'alias'], true);
    }

    private static function returnsResponse(ClassMethod $method): bool
    {
        $returned = $method->returnType === null ? [] : [$method->returnType];
        $names = NodeIndex::findInstanceOf($returned, Name::class);

        return $method->isPublic() && array_any($names, fn (Name $name): bool => self::regexMatch(self::RESPONSES, $name->toString()) === 1);
    }

    // ----------[ Tests ]----------

    /**
     * A service outside the HTTP code that only HTTP code uses is HTTP code: it becomes a resolver in the HTTP folder.
     * A class outside it never answers with an HTTP response.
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
                return [new FixtureCase('a response outside http and a service only http uses are listed', ['tests/Deprecated/Fixtures/HttpOnlyServices', 'tests/Deprecated/Fixtures/HttpOnlyServices/Contracts/ListedTitle.php', 'tests/Deprecated/Fixtures/HttpOnlyServices/Support/ListedTitle.php', 'tests/Deprecated/Fixtures/HttpOnlyServices/Support/NoteOpener.php'], [['kind' => 'interface', 'class' => 'App\Notes\Contracts\ListedTitle', 'line' => 7, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'class', 'class' => 'App\Notes\NoteReport', 'line' => 12, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'names', 'class' => 'App\Notes\Support\NoteCounter', 'line' => 14, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'class', 'class' => 'App\Http\Controllers\NoteController', 'line' => 14, 'isHttp' => true, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'names', 'class' => 'App\Notes\Support\NoteTitle', 'line' => 16, 'isHttp' => true, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'names', 'class' => 'App\Notes\Support\NoteCounter', 'line' => 16, 'isHttp' => true, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'names', 'class' => 'App\Notes\Contracts\ListedTitle', 'line' => 16, 'isHttp' => true, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'class', 'class' => 'App\Notes\Providers\NotesServiceProvider', 'line' => 11, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'names', 'class' => 'Illuminate\Support\ServiceProvider', 'line' => 11, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'names', 'class' => 'App\Notes\Contracts\ListedTitle', 'line' => 15, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => true], ['kind' => 'names', 'class' => 'App\Notes\Support\ListedTitle', 'line' => 15, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => true], ['kind' => 'class', 'class' => 'App\Notes\Support\ListedTitle', 'line' => 9, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => ['App\Notes\Contracts\ListedTitle'], 'isWiring' => false], ['kind' => 'class', 'class' => 'App\Notes\Support\NoteOpener', 'line' => 12, 'isHttp' => false, 'returnsResponse' => true, 'contracts' => [], 'isWiring' => false], ['kind' => 'class', 'class' => 'App\Notes\Support\NoteTitle', 'line' => 20, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'class', 'class' => 'App\Notes\Support\NoteCounter', 'line' => 28, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'names', 'class' => 'Illuminate\Http\RedirectResponse', 'line' => 14, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false], ['kind' => 'names', 'class' => 'Illuminate\Http\RedirectResponse', 'line' => 16, 'isHttp' => false, 'returnsResponse' => false, 'contracts' => [], 'isWiring' => false]])];
            }

            private const string REMOVE_INTERFACE = 'Consider removing the interface and use the implementation directly.';

            private const string NOT_SERVICES = '/\\\\(Data|Dtos|Resources|Models|Enums|Exceptions|Commands|Events|Listeners|Providers|Attributes|Mcp|Console|States|Jobs|Facades|Pipelines|Resolvers)\\\\|(Data|Dto|Resource|Exception|Command|Handler|Event|Listener|Provider|Tool|Policy|Domain|Pipeline)$/';

            #[TimeLimit(seconds: 20, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_service_outside_http_is_used_only_by_http_code(): void
            {
                $this->assertNoResults($this->projectFaults(), 'Make it a resolver in the HTTP code: ');
            }

            public function test_a_response_outside_http_and_a_service_only_http_uses_are_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Deprecated/Fixtures/HttpOnlyServices')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame([
                    'tests/Deprecated/Fixtures/HttpOnlyServices/Contracts/ListedTitle.php:7',
                    'tests/Deprecated/Fixtures/HttpOnlyServices/Support/ListedTitle.php:9',
                    'tests/Deprecated/Fixtures/HttpOnlyServices/Support/NoteOpener.php:12',
                    'tests/Deprecated/Fixtures/HttpOnlyServices/Support/NoteOpener.php:20',
                ], $locations);

                $this->assertStringContainsString(
                    self::REMOVE_INTERFACE,
                    $faults[0],
                );
            }

            /**
             * @return list<string>
             */
            private function projectFaults(): array
            {
                $folders = [
                    base_path('app'),
                    base_path('database'),
                    ...DomainFileReader::domainCode(),
                    ...DomainFileReader::domainFolders('database'),
                ];

                return $this->faultsIn($folders);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $declared = [];
                $users = [];
                $implementations = [];

                foreach (ArchitectureTester::findingsInFolders(HttpOnlyServiceScan::class, $folders) as $path => $results) {
                    $file = str_replace(base_path().'/', '', $path);

                    foreach ($results as $result) {
                        $class = $result['class'];

                        if ($result['kind'] === 'names') {
                            if (! $result['isWiring']) {
                                $users[$class][$file] = $result['isHttp'];
                            }

                            continue;
                        }

                        $declared[$class] = [...$result, 'file' => $file];

                        foreach ($result['contracts'] as $contract) {
                            $implementations[$contract][] = $class;
                        }
                    }
                }

                $faults = [];

                foreach ($declared as $class => $declaration) {
                    $classUsers = $users[$class] ?? [];

                    foreach ($declaration['contracts'] as $contract) {
                        $classUsers = array_replace($classUsers, $users[$contract] ?? []);
                    }

                    $count = count($implementations[$class] ?? []);
                    $fault = $this->faultOf($class, $declaration, $classUsers, $count);

                    if ($fault !== null) {
                        $faults[] = "{$declaration['file']}:{$declaration['line']}\t{$class}: {$fault}";
                    }
                }

                sort($faults);

                return $faults;
            }

            /**
             * @param  array{kind: string, isHttp: bool, returnsResponse: bool, file: string}  $declaration
             * @param  array<string, bool>  $users  each file that names the class, with whether it is HTTP code
             */
            private function faultOf(string $class, array $declaration, array $users, int $implementations): string|null
            {
                if ($declaration['isHttp'] || preg_match(self::NOT_SERVICES, $class) === 1) {
                    return null;
                }

                if ($declaration['returnsResponse']) {
                    return 'answers with an HTTP response';
                }

                unset($users[$declaration['file']]);

                if ($users === [] || in_array(false, $users, true)) {
                    return null;
                }

                if ($declaration['kind'] === 'interface' && ($implementations === 1 || count($users) === 1)) {
                    return 'only HTTP code uses it. '.self::REMOVE_INTERFACE;
                }

                return 'only HTTP code uses it';
            }
        };
    }
}
