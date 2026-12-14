<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The methods of a form request, or of a trait a request uses, that take a service or a repository: a request only
 * reads its input, and looking a value up with it belongs in a resolver. Laravel's own validation hooks, which it
 * fills from the container, and the private methods they call are left out.
 *
 * @extends CodeValidator<array{line: int, method: string, service: string}>
 */
final readonly class RequestServiceScan extends CodeValidator
{
    private const array SERVICE_ENDINGS = [
        'Repository',
        'Service',
        'Secrets',
        'Directory',
        'Reader',
        'Registry',
        'Finder',
    ];

    /**
     * The folders of the value classes a request folder may hold beside its requests, which are no requests.
     */
    private const array VALUE_FOLDERS = [
        '/Data/',
        '/Dtos/',
        '/Resources/',
    ];

    private const array VALIDATION_HOOKS = [
        'after',
        'withValidator',
        'authorize',
        'rules',
        'prepareForValidation',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'request-services-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Http/Requests/') || self::isValueFile($file->path)) {
            return [];
        }

        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            foreach ($class->getMethods() as $method) {
                $results = [
                    ...$results,
                    ...self::servicesTakenBy($method),
                ];
            }
        }

        return $results;
    }

    /**
     * @param  ClassMethod  $method
     * @return list<array{line: int, method: string, service: string}>
     */
    private static function servicesTakenBy(ClassMethod $method): array
    {
        $name = $method->name->toString();

        if ($method->isPrivate() || in_array($name, [...self::VALIDATION_HOOKS, '__construct'], true)) {
            return [];
        }

        $services = [];

        foreach ($method->params as $parameter) {
            $type = $parameter->type;

            if ($type instanceof Name && self::isService($type->getLast())) {
                $services[] = [
                    'line' => $parameter->getStartLine(),
                    'method' => $name,
                    'service' => $type->getLast(),
                ];
            }
        }

        return $services;
    }

    /**
     * @param  string  $class
     * @return bool
     */
    private static function isService(string $class): bool
    {
        return array_any(self::SERVICE_ENDINGS, fn (string $ending): bool => str_ends_with($class, $ending));
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isValueFile(string $path): bool
    {
        return array_any(self::VALUE_FOLDERS, static fn (string $folder) => str_contains($path, $folder));
    }

    // ----------[ Tests ]----------

    /**
     * A request reads its input and nothing more: a method that takes a service or a repository to look something up
     * moves that lookup into a resolver.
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
                    new FixtureCase('a request method taking a repository is listed', [
                        'tests/Fixtures/RequestServices',
                        'tests/Fixtures/RequestServices/Http/Requests/NoteRequest.php',
                    ], [[
                        'line' => 12,
                        'method' => 'target',
                        'service' => 'NoteRepository',
                    ]]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_request_method_takes_a_service(): void
            {
                $folders = [
                    base_path('app'),
                    ...DomainFileReader::domainCode(),
                ];

                $this->assertNoResults($this->faultsIn($folders), 'Look it up in a resolver: ');
            }

            public function test_a_request_method_taking_a_repository_is_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/RequestServices')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame(['tests/Fixtures/RequestServices/Http/Requests/NoteRequest.php:12'], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(RequestServiceScan::class, $folders) as $path => $results) {
                    $file = str_replace(base_path().'/', '', $path);

                    foreach ($results as $result) {
                        $faults[] = "{$file}:{$result['line']}\t{$result['method']}({$result['service']})";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}
