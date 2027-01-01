<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use Domain\Core\Agents\Contracts\GoalList;

/**
 * Gives a test a second kind of goal beside those of the domains.
 */
trait AddsMadeUpGoals
{
    /**
     * The made-up kind, which the journal lists from here on.
     */
    private function addMadeUpGoals(): MadeUpGoals
    {
        $goals = new MadeUpGoals();
        $real = $this->app->make(Journal::class);
        $journal = $this->createStub(Journal::class);
        $added = new ClassSelection([new JournalClass(MadeUpGoals::class, JournalClass::ENGINE)]);

        foreach (['domains', 'models', 'commands', 'tools', 'states', 'pages', 'dispatchers', 'classes'] as $list) {
            $journal->method($list)->willReturnCallback($real->{$list}(...));
        }

        $journal->method('extensions')->willReturn(ClassSelection::joined($real->extensions(), $added));
        $this->app->instance(MadeUpGoals::class, $goals);
        $this->app->instance(Journal::class, $journal);
        $this->app->forgetInstance(GoalList::class);

        return $goals;
    }
}
