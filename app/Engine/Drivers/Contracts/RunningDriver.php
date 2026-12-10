<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * One running program, started by its driver.
 */
interface RunningDriver
{
    /**
     * Sends one prompt and delivers what the program answers until its turn completes.
     */
    public function send(string $prompt): void;

    /**
     * Stops the program; a second stop does nothing.
     */
    public function stop(): void;

    /**
     * The provider's own session or thread the program is in, which a later start resumes.
     */
    public function sessionId(): string;
}
