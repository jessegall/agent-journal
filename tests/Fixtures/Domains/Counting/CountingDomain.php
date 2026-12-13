<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Counting;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Concerns\HasStates;
use App\Deprecated\Records\Contracts\StateProvider;
use App\Deprecated\Domains\Domain;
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

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function states(): array
    {
        return [CountFactsState::class];
    }
}
