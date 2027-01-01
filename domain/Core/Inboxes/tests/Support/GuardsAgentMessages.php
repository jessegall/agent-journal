<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Bus\MessageCollector;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use Domain\Core\Inboxes\Contracts\AgentMessageGuard;
use Domain\Core\Inboxes\Support\AgentMessageGate;
use Domain\Core\Inboxes\Support\OutsiderPlaces;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Puts a guard over what agents write in place, as an extension does.
 */
trait GuardsAgentMessages
{
    /**
     * Asks the guard from now on, or nobody when none is given.
     */
    protected function guardMessagesWith(AgentMessageGuard|null $guard = null): AgentMessageGate
    {
        $journal = $this->createStub(Journal::class);
        $classes = [];

        if ($guard !== null) {
            $this->app->instance(AgentMessageGuard::class, $guard);
            $classes[] = new JournalClass(AgentMessageGuard::class, JournalClass::ENGINE);
        }

        $journal->method('extensions')->willReturn(new ClassSelection($classes));

        $gate = new AgentMessageGate(
            $journal,
            $this->app->make(UserReader::class),
            $this->app->make(OutsiderPlaces::class),
            $this->app->make(MessageCollector::class),
            $this->app->make(Dispatcher::class),
        );

        // Bound, so it stays when a job or a turn lets go of what is kept for a request.
        $this->app->bind(AgentMessageGate::class, static fn (): AgentMessageGate => $gate);

        return $gate;
    }
}
