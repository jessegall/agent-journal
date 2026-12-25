<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\JournalOwners;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request of the terminal in which someone takes a sign-in over. It comes with no session: its one-time code is its
 * only way in, and counts while whoever got it is still an owner.
 */
#[Scoped]
abstract class TunnelLineRequest extends FormRequest
{
    /**
     * Whether whoever got the code may still sign the journal in.
     */
    public function authorize(ActorResolver $actors, JournalOwners $owners): bool
    {
        return $this->tunnel()->code_actor_id
            ->flatMap($actors->findActor(...))
            ->filter($owners->includes(...))
            ->isDefined();
    }

    /**
     * The tunnel that waits for the machine with the code.
     */
    public function tunnel(): JournalTunnel
    {
        return JournalTunnel::query()->waitingOnCode($this->code())->option()->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The one-time code; empty without one.
     */
    abstract public function code(): string;
}
