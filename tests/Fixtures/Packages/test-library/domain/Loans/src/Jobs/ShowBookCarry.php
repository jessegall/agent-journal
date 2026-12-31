<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Jobs;

use Acme\TestLibrary\Loans\Broadcasts\BookCarryShown;
use Acme\TestLibrary\Loans\Http\BookCarryReader;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends the book on its way to every user, once the loan is saved.
 */
#[DisplayOnly]
final readonly class ShowBookCarry implements Job
{
    /**
     * Sends the value as the page reads it.
     */
    public function handle(BookCarryReader $carries, UserReader $users, Dispatcher $events): void
    {
        $events->dispatch(new BookCarryShown($users->ids(), BookCarryShown::SUBJECT, $carries->read()));
    }
}
