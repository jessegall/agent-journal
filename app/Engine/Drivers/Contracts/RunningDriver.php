<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\PromptDelivery;

/**
 * One running program, started by its driver.
 */
interface RunningDriver
{
    /**
     * Sends one prompt, telling the delivery when it was handed over, and delivers what the program answers until its
     * turn completes; a failure while reading the answer never sends the prompt again.
     */
    public function send(string $prompt, PromptDelivery $delivery): void;

    /**
     * Stops the program; a second stop does nothing.
     */
    public function stop(): void;

    /**
     * The provider's own session or thread the program is in, which a later start resumes.
     */
    public function sessionId(): string;
}
