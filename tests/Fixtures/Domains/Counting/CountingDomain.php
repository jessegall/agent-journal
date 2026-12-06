<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Counting;

use App\Domains\Concerns\HasStates;
use App\Records\Contracts\StateProvider;
use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\Counting\States\CountFactsState;

/**
 * A fixture domain whose one state counts the facts of its subject, so a test sees a fact reach a state's frame.
 */
final class CountingDomain extends Domain implements StateProvider
{
    use HasStates;

    public function description(): string
    {
        return 'A fixture domain whose state counts the facts it hears.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()->build();
    }

    public function states(): array
    {
        return [CountFactsState::class];
    }
}
