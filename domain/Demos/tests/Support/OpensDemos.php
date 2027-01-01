<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use Domain\Demos\Commands\ReadyDemoRun\ReadyDemoRunCommand;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Resources\DemoResource;
use Domain\Demos\Support\DemoAddress;
use Illuminate\Support\Facades\Auth;

/**
 * Seeds a demo that answers, and the session a one-time code is asked from.
 */
trait OpensDemos
{
    use SeedsDemos;

    private const string JOURNAL = 'http://localhost';

    /**
     * @return DemoResource
     */
    private function runningDemo(): DemoResource
    {
        $demo = $this->demo();

        $this->dispatch(new ReadyDemoRunCommand($demo->id, DemoRunData::new(1)));

        return $demo;
    }

    /**
     * @param  DemoResource  $demo
     * @return string
     */
    private function doorOf(DemoResource $demo): string
    {
        return DemoAddress::originOf($demo->hostName);
    }

    /**
     * A stored session signed in as the acting account.
     */
    private function storedSession(): string
    {
        $session = app('session')->driver();

        $session->setId(str_repeat('a', 40));
        $session->start();
        $session->put(Auth::guard('web')->getName(), $this->current()->actor()->actorId());
        $session->save();

        return $session->getId();
    }

    /**
     * @param  string  $sessionId
     * @return void
     */
    private function endSession(string $sessionId): void
    {
        app('session')->driver()->getHandler()->destroy($sessionId);
    }
}
