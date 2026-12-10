<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ResolverOnlyMethodScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Logic only resolvers use lives with them: a method one resolver alone calls moves into it, and a class whose methods
 * only resolvers call becomes a trait they share. Seams, repositories and scoped classes stay.
 */
final class ResolverOnlyMethodsTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_class_outside_http_holds_logic_only_resolvers_use(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Move it to the resolvers that use it: ');
    }

    public function test_a_method_one_resolver_uses_and_a_class_only_resolvers_use_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/ResolverOnlyMethods')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/ResolverOnlyMethods/NoteList.php:21',
            'tests/Fixtures/ResolverOnlyMethods/NoteList.php:31',
            'tests/Fixtures/ResolverOnlyMethods/NoteList.php:39',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $declared = [];
        $calls = [];

        foreach (ArchitectureTester::findingsInFolders(ResolverOnlyMethodScan::class, $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                if ($result['kind'] === 'declares') {
                    $declared[$result['owner']]['file'] = $file;
                    $declared[$result['owner']]['implements'] = $result['implements'];
                    $declared[$result['owner']]['methods'][$result['method']] = $result['line'];
                    $declared[$result['owner']]['shared'][$result['method']] = $result['sharesInternals'];
                } else {
                    $calls[$result['method']][] = $result;
                }
            }
        }

        $faults = [];
        $seams = $this->contractsOfSeveralClasses($declared);

        foreach ($declared as $class => $declaration) {
            $isSeam = array_intersect($declaration['implements'], $seams) !== [];

            if ($isSeam || ! $this->isServiceFile($declaration['file'])) {
                continue;
            }

            $faults = [...$faults, ...$this->faultsOf($class, $declaration, $calls)];
        }

        sort($faults);

        return $faults;
    }

    /**
     * @param  array{file: string, implements: list<string>, methods: array<string, int>, shared: array<string, bool>}  $declaration
     * @param  array<string, list<array{owner: string, receiver: string, isResolver: bool}>>  $calls
     * @return list<string>
     */
    private function faultsOf(string $class, array $declaration, array $calls): array
    {
        $types = [$class, ...$declaration['implements']];
        $resolvers = [];
        $faults = [];
        $isResolverLogic = true;

        foreach ($declaration['methods'] as $method => $line) {
            if ($declaration['shared'][$method]) {
                $isResolverLogic = false;

                continue;
            }

            $callers = $this->callersOf($method, $types, $calls[$method] ?? []);
            $isCalledByType = in_array(true, array_map(fn (array $call): bool => $call['receiver'] !== '', $callers), true);

            if (! $isCalledByType) {
                continue;
            }

            $owners = array_values(array_unique(array_column($callers, 'owner')));
            $isResolverOnly = ! in_array(false, array_column($callers, 'isResolver'), true);
            $classOwner = $this->ownerOf($class);
            $isOneOwner = array_all($owners, fn (string $owner): bool => $this->ownerOf($owner) === $classOwner);

            if (! $isOneOwner) {
                $isResolverLogic = false;

                continue;
            }

            if (! $isResolverOnly) {
                $isResolverLogic = false;

                continue;
            }

            $resolvers = [...$resolvers, ...$owners];

            if (count($owners) === 1) {
                $location = "{$declaration['file']}:{$line}";
                $faults[] = "{$location}\t{$class}::{$method} only {$owners[0]} calls: move it there";
            }
        }

        $resolvers = array_values(array_unique($resolvers));

        if ($isResolverLogic && $faults === [] && count($resolvers) > 1) {
            $list = implode(', ', $resolvers);
            $firstLine = min([...array_values($declaration['methods']), PHP_INT_MAX]);
            $fault = "{$class} only resolvers use ({$list}): share it as a trait";
            $faults[] = "{$declaration['file']}:{$firstLine}\t{$fault}";
        }

        return $faults;
    }

    /**
     * The calls of the method on the class, on a contract it implements, or on an object whose type the file does not
     * say, counted as a call on the class so that nothing is moved on a guess.
     *
     * @param  list<string>  $types
     * @param  list<array{owner: string, receiver: string, isResolver: bool}>  $calls
     * @return list<array{owner: string, receiver: string, isResolver: bool}>
     */
    private function callersOf(string $method, array $types, array $calls): array
    {
        return array_values(array_filter(
            $calls,
            fn (array $call): bool => $call['receiver'] === '' || in_array($call['receiver'], $types, true),
        ));
    }

    /**
     * The contracts more than one class carries out, such as a domain's class and the core's answer for when the
     * domain is off: a seam between owners, not logic to move.
     *
     * @param  array<string, array{file: string, implements: list<string>, methods: array<string, int>, shared: array<string, bool>}>  $declared
     * @return list<string>
     */
    private function contractsOfSeveralClasses(array $declared): array
    {
        $counts = array_count_values(array_merge(...array_column($declared, 'implements')));

        return array_keys(array_filter($counts, fn (int $count): bool => $count > 1));
    }

    /**
     * The core or the domain a class belongs to: logic moves only within one owner.
     */
    private function ownerOf(string $class): string
    {
        return preg_match('/^Domain\\\\(\w+)\\\\/', $class, $match) === 1 ? $match[1] : 'core';
    }

    /**
     * A class outside HTTP that is no model, value, command, event, listener, state, exception or test, and no
     * repository, which owns the queries of its table whoever asks them.
     */
    private function isServiceFile(string $file): bool
    {
        $types = 'Http|Models|Data|Dtos|Resources|Commands|Events|Listeners|States|Exceptions|Enums|Repositories';

        return preg_match("#/({$types})/#", $file) !== 1;
    }
}
