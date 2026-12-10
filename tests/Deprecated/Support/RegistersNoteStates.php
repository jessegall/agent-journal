<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Domains\Bootstrappers\StatesBootstrapper;
use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Providers\DomainEventServiceProvider;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\NotesDomain;

/**
 * Adds the Notes fixture module to the application state declarations.
 */
trait RegistersNoteStates
{
    private function providerWithNotes(): DomainEventServiceProvider
    {
        $registry = $this->app->make(DomainRegistry::class);

        if (! $registry->has('Notes')) {
            $classes = array_map(fn (DomainEntry $entry) => $entry->className(), $registry->all());
            $registry = DomainRegistry::from([...$classes, DispatchFixtureDomain::class, NotesDomain::class]);
            $this->app->instance(DomainRegistry::class, $registry);
        }

        $this->app->make(StatesBootstrapper::class)($registry->get('Notes'));

        return new DomainEventServiceProvider($this->app);
    }
}
