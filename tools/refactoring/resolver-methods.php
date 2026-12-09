<?php

declare(strict_types=1);

/*
 * Lists every selecting method of every model resolver with what it filters on: the context a scope will give (actor,
 * project, agent, session), an id, or a status or type. Writes the list grouped by resolver and a summary of the methods
 * that only filter on context and so go once the scopes exist: php tools/refactoring/resolver-methods.php [<output file>]
 */

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

require __DIR__.'/../../vendor/autoload.php';

const CONTEXT_CALLS = [
    'actor' => [
        'forActor',
        'ownedBy',
        'acrossActors',
        'ofActor',
        'byActor',
        'requestedBy',
        'heldBy',
        'historyOf',
        'acrossEveryAgent',
    ],
    'project' => [
        'forProject',
        'inProject',
        'forProject',
        'forProjects',
        'acrossProjects',
        'listedWithProject',
        'outsideProject',
        'workingIn',
    ],
    'agent' => [
        'ofAgent',
        'ofAgents',
        'runningFor',
        'childrenOf',
        'forAgent',
        'ofAgentIn',
    ],
    'session' => [
        'ofSession',
        'ofSessions',
        'liveOf',
    ],
];

const CONTEXT_PARAMETERS = [
    'actor' => [
        'actor',
        'owner',
        'reader',
        'recipient',
        'holder',
        'caller',
        'author',
        'follower',
        'viewer',
    ],
    'project' => [
        'projectId',
        'project',
        'projectIds',
        'projects',
    ],
    'agent' => [
        'agentId',
        'agent',
        'agentIds',
        'parent',
    ],
    'session' => [
        'sessionId',
        'session',
        'sessionIds',
        'sessions',
    ],
];

const PLUMBING = [
    'withScope',
    'refusing',
    'limit',
    'get',
    'first',
    'firstOrFail',
    'sole',
    'exists',
    'count',
    'pluck',
    'value',
    'all',
    'keyBy',
    'map',
    'mapWithKeys',
    'values',
    'with',
    'withCount',
    'clone',
    'locked',
    'lock',
    'option',
    'firstOr',
    'findOr',
    'findOrFail',
    'select',
    'chunkById',
    'toArray',
    'modelKeys',
    'max',
    'min',
    'sum',
    'getOrThrow',
    'oldestFirst',
    'newestFirst',
    'byCreatedAt',
    'inIdOrder',
    'byId',
    'byName',
    'lastWorkedFirst',
    'oldestDueFirst',
];

main($argv[1] ?? 'storage/framework/resolver-methods.md');

function main(string $output): void
{
    $coreResolvers = DomainFileReader::pathsMatching('app/Resolvers/*/*Resolver.php');
    $domainResolvers = DomainFileReader::pathsMatching('domain/*/src/Resolvers/*Resolver.php');
    $files = [
        ...$coreResolvers,
        ...$domainResolvers,
    ];
    $resolvers = array_filter(array_merge(...array_map(methodsOf(...), $files)));
    file_put_contents($output, resolver_method_list($resolvers));
    $count = array_sum(array_map('count', $resolvers));
    echo "{$count} methods in ".count($resolvers)." resolvers written to {$output}\n";
}

/**
 * @return array<string, list<array{method: string, narrows: array<string, list<string>>}>>
 */
function methodsOf(string $file): array
{
    $source = (string) file_get_contents($file);

    if (! str_contains($source, 'extends ModelResolver')) {
        return [];
    }

    $statements = ParsedFile::fromPath($file)->statements;
    $methods = new NodeFinder()->findInstanceOf($statements, ClassMethod::class);
    $byName = [];

    foreach ($methods as $method) {
        $byName[$method->name->toString()] = $method;
    }

    $selections = [];

    foreach ($methods as $method) {
        $name = $method->name->toString();

        if (! $method->isStatic() || ! str_starts_with($name, 'scope')) {
            continue;
        }

        $selecting = lcfirst(substr($name, 5));
        $read = $byName['read'.ucfirst($selecting)] ?? null;
        $selections[] = [
            'method' => signatureOf($selecting, $method),
            'narrows' => narrowingOf($method, $read),
        ];
    }

    return [basename($file, '.php') => $selections];
}

function signatureOf(string $name, ClassMethod $method): string
{
    $printer = new Standard();
    $parameters = array_map(fn (Node\Param $parameter) => $printer->prettyPrint([$parameter]), $method->params);

    return $name.'('.implode(', ', $parameters).')';
}

/**
 * @return array<string, list<string>>
 */
function narrowingOf(ClassMethod $scope, ClassMethod|null $read): array
{
    $narrows = [];
    $calls = new NodeFinder()->findInstanceOf(array_filter([$scope, $read]), MethodCall::class);

    foreach ($calls as $call) {
        if (! $call->name instanceof Node\Identifier) {
            continue;
        }

        $name = $call->name->toString();
        $narrowingType = contextOfCall($name) ?? ($name === 'whereKey' ? 'id' : (in_array($name, PLUMBING, true) ? null : 'status or kind'));

        if ($narrowingType !== null) {
            $narrows[$narrowingType][] = $name;
        }
    }

    foreach ($scope->params as $parameter) {
        $variable = $parameter->var instanceof Node\Expr\Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
        $narrowingType = contextOfParameter($variable);

        if ($narrowingType !== null) {
            $narrows[$narrowingType][] = '$'.$variable;
        }
    }

    return array_map(fn (array $names) => array_values(array_unique($names)), $narrows);
}

function contextOfCall(string $name): string|null
{
    foreach (CONTEXT_CALLS as $narrowingType => $names) {
        if (in_array($name, $names, true)) {
            return $narrowingType;
        }
    }

    return null;
}

function contextOfParameter(string $name): string|null
{
    foreach (CONTEXT_PARAMETERS as $narrowingType => $names) {
        if (in_array($name, $names, true)) {
            return $narrowingType;
        }
    }

    return null;
}

/**
 * @param  array<string, list<array{method: string, narrows: array<string, list<string>>}>>  $resolvers
 */
function resolver_method_list(array $resolvers): string
{
    $contextOnly = [];
    $lines = [];
    ksort($resolvers);

    foreach ($resolvers as $resolver => $methods) {
        $lines[] = "## {$resolver}";

        foreach ($methods as $selecting) {
            $narrowingLines = array_map(fn (string $narrowingType, array $names) => "{$narrowingType}: ".implode(', ', $names), array_keys($selecting['narrows']), $selecting['narrows']);
            $lines[] = "- {$selecting['method']} | ".($narrowingLines === [] ? 'nothing' : implode(' | ', $narrowingLines));
            $narrowingTypes = array_keys($selecting['narrows']);

            if ($narrowingTypes !== [] && array_diff($narrowingTypes, [
                'actor',
                'project',
                'agent',
                'session',
                'id',
            ]) === [] && array_diff($narrowingTypes, ['id']) !== []) {
                $contextOnly[] = "- {$resolver}::{$selecting['method']} | ".implode(', ', $narrowingTypes);
            }
        }

        $lines[] = '';
    }

    $total = array_sum(array_map('count', $resolvers));
    $header = [
        "# Resolver selecting methods: {$total}",
        '',
        '## Only context and id: these go once the class scopes give the context ('.count($contextOnly).')',
        ...$contextOnly,
        '',
        '## Every selecting method, by resolver: what it narrows on',
        '',
    ];

    return implode("\n", [...$header, ...$lines])."\n";
}
