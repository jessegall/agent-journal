<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Registration;

use App\Deprecated\Bus\Contracts\PipelineRunner;
use App\Deprecated\Bus\ListenerDeclarationSet;
use App\Deprecated\Bus\ListenerOwnership;
use App\Deprecated\Bus\ListenerRegistry;
use App\Deprecated\Bus\Pipes\ExpandGroupListener;
use App\Deprecated\Bus\Pipes\GateListenersByDomain;
use App\Deprecated\Bus\Pipes\SeparateTransactionListener;
use App\Deprecated\Bus\Pipes\ValidateListenerPair;

/**
 * Runs the steps for discovering, checking and registering event listeners: the dispatcher's ordinary ones and the
 * transaction listeners the command's transaction runs, from the same source on discovery and on a cached map.
 *
 * @deprecated
 */
final readonly class ListenerRegistration
{
    public function __construct(private PipelineRunner $runner, private ListenerOwnership $ownership) {}

    /**
     * The checked pairs for the event cache, transaction listeners included, so both lanes are built from it again.
     *
     * @param  array<string, list<string>>  $events
     * @return array<string, list<string>>
     */
    public function discover(array $events): array
    {
        $declarations = $this->runner->runSteps(
            [ExpandGroupListener::class, ValidateListenerPair::class, SeparateTransactionListener::class],
            new ListenerDeclarationSet($events, $this->ownership),
            ListenerDeclarationSet::class,
        );

        return array_merge_recursive($declarations->events, $declarations->inCommandTransaction, $declarations->durable);
    }

    /**
     * @param  array<string, list<string>>  $events
     */
    public function registerCached(array $events): ListenerRegistry
    {
        return $this->runner->runSteps(
            [ValidateListenerPair::class, SeparateTransactionListener::class, GateListenersByDomain::class],
            new ListenerDeclarationSet($events, $this->ownership),
            ListenerRegistry::class,
        );
    }

    /**
     * @param  array<string, list<string>>  $events
     */
    public function registerDiscovered(array $events): ListenerRegistry
    {
        return $this->runner->runSteps(
            [SeparateTransactionListener::class, GateListenersByDomain::class],
            new ListenerDeclarationSet($events, $this->ownership),
            ListenerRegistry::class,
        );
    }
}
