<?php

declare(strict_types=1);

namespace Domain\Code\Jobs\Concerns;

use Domain\Code\Support\AnswerSender;
use Domain\Projects\Enums\ProjectReadRefusal;
use Illuminate\Container\Container;
use Illuminate\Queue\InteractsWithQueue;

/**
 * A job that asks about files: a program still starting, or a service that is down, is tried again for a while, and a
 * fault leaves nobody waiting.
 */
trait WaitsForReader
{
    use InteractsWithQueue;

    private const int PAUSE_SECONDS = 2;

    private const int SERVICE_PAUSE_SECONDS = 20;

    /**
     * The line that is for reading files alone.
     */
    public string $connection = 'files';

    /**
     * The first time in a project a container is made too.
     */
    public int $timeout = 120;

    /**
     * How often it tries while a machine prepares.
     */
    public int $tries = 45;

    /**
     * A fault is no reason to try again: the person can.
     */
    public int $maxExceptions = 1;

    /**
     * Says that nothing could be read, so the editor never waits for an answer that does not come.
     */
    public function failed(): void
    {
        $this->refuseAll(Container::getInstance()->make(AnswerSender::class), ProjectReadRefusal::Unreadable);
    }

    /**
     * Gives everything that was asked the same reason why there is no answer.
     */
    abstract private function refuseAll(AnswerSender $sender, ProjectReadRefusal $refusal): void;

    /**
     * Tries again in a moment; the first time the person is told, and after the last they are told why it gave up.
     */
    private function waitForProgram(AnswerSender $sender, ProjectReadRefusal $givenUp): void
    {
        if ($this->attempts() >= $this->tries) {
            $this->refuseAll($sender, $givenUp);

            return;
        }

        if ($this->attempts() === 1) {
            $this->refuseAll($sender, ProjectReadRefusal::Preparing);
        }

        $this->release(self::PAUSE_SECONDS);
    }

    /**
     * Says that the service is down and tries again later, while it has tries left.
     */
    private function waitForService(AnswerSender $sender): void
    {
        $this->refuseAll($sender, ProjectReadRefusal::ServiceUnreachable);

        if ($this->attempts() < $this->tries) {
            $this->release(self::SERVICE_PAUSE_SECONDS);
        }
    }
}
