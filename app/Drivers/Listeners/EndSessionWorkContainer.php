<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\SessionWorkHost;
use App\Sessions\Events\SessionClosed;

/**
 * Removes a closed session's work container once the close is committed, ending the watched processes it still ran:
 * they outlive a turn, never their session.
 */
final readonly class EndSessionWorkContainer implements Listener
{
    public function __construct(private SessionWorkHost $work) {}

    public function handle(SessionClosed $event): void
    {
        $input = SessionInput::from(['sessionId' => $event->sessionId]);
        $this->work->notifyEnd($input);
    }
}
