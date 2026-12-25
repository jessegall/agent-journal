<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request of the terminal in which an owner takes a sign-in over. It has no session, only the one-time code of its line.
 */
#[Scoped]
abstract class TunnelLineRequest extends JournalTunnelRequest
{
    /**
     * The one-time code; empty without one.
     */
    abstract public function code(): string;

    /**
     * The tunnel that waits for the machine with the code.
     */
    public function tunnel(): JournalTunnel
    {
        return JournalTunnel::query()->waitingOnCode($this->code())->option()->getOrThrow(new NotFoundHttpException());
    }
}
