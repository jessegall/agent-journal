<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Bus\Contracts\Job;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Runs\ScriptChain;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends an actor the text of a script the way an actor of its type gets it.
 */
final readonly class SendScriptText implements Job, ShouldQueue
{
    /**
     * @param  class-string<ScriptRecipient>  $recipient
     * @param  string  $actorId
     * @param  ScriptDeliveryData  $delivery
     * @param  string  $text
     */
    public function __construct(
        public string $recipient,
        public string $actorId,
        public ScriptDeliveryData $delivery,
        public string $text,
    ) {}

    /**
     * Sends the text one step deeper in the chain of scripts.
     */
    public function handle(Container $container, ScriptChain $chain): void
    {
        $recipient = $container->make($this->recipient);

        $key = ActorKey::of($recipient)->key;

        $chain->attempt($key, fn () => $recipient->send($this->actorId, $this->delivery, $this->text));
    }
}
