<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Contracts\PreparedStartRegistry;
use App\Engine\Sessions\Dto\HookReply;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Answers the start of a session, and notifies the domains of the exact text it was sent.
 */
final readonly class SessionStartHandler
{
    public function __construct(
        private CommandBus $commands,
        private PreparedStartRegistry $starts,
        private DisplayDelivery $delivery,
        private Dispatcher $events,
    ) {}

    /**
     * The reply to the start, which is admitted before any state answers it.
     *
     * @param  ProviderHookProtocol  $hooks
     * @param  RunOrigin  $origin
     * @param  HookCall  $start
     * @param  Option<HookRequest>  $sending
     * @return HookReply
     */
    public function replyTo(
        ProviderHookProtocol $hooks,
        RunOrigin $origin,
        HookCall $start,
        Option $sending = new None(),
    ): HookReply {
        $hookId = HookId::next();
        $call = $start->withHookId($hookId);

        $this->starts->admit($origin, $hookId);

        $response = $this->commands->dispatch(new ReceiveHookCallCommand($origin->runId, $call, $sending));
        $reply = HookReply::of($hooks, $call, $response);

        if ($reply->isRepeatedOrRefused()) {
            $this->starts->forget($hookId);

            return $reply;
        }

        $this->delivery->attempt(
            SessionReplyPrepared::class,
            fn () => $this->announce($origin, $hookId, $reply),
        );

        return $reply;
    }

    /**
     * Keeps the start for the rest of the request while its event is sent, and lets go of it after.
     */
    private function announce(RunOrigin $origin, string $hookId, HookReply $reply): void
    {
        try {
            $this->starts->keep($origin, $hookId, $reply->call->isAfterCompaction(), $reply->text());

            $this->events->dispatch(new SessionReplyPrepared($origin, $hookId));
        } finally {
            $this->starts->forget($hookId);
        }
    }
}
