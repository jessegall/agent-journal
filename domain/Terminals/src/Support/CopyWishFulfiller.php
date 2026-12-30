<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Terminals\Data\CopyWishData;
use Domain\Terminals\Dto\MachineRunNotice;
use Domain\Terminals\Events\CopyKeptReported;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;

/**
 * Cleans up after a child agent whose copy somebody asked to remove, once it was looked at, or says what keeps it.
 */
final readonly class CopyWishFulfiller
{
    /**
     * The most characters of a notice.
     */
    private const int TEXT_LIMIT = 240;

    public function __construct(
        private MachineCopyLog $log,
        private AgentsApi $agents,
        private NotificationsApi $notifications,
        private ActorNameReader $names,
        private Dispatcher $events,
    ) {}

    /**
     * Cleans up after the agent of the chat, or gives who asked one notice of what keeps it; either way the wish ends.
     * That of an agent that is gone ends at once.
     */
    public function fulfil(TerminalChat $chat, string $branch, CopyWishData $wish): void
    {
        $filters = AgentFilters::forActors([$chat->agent_actor_id]);

        foreach ($this->agents->findFirst($filters) as $agent) {
            $this->retire($agent, $chat, $wish);
        }

        $this->log->dropWish($branch);
    }

    /**
     * Cleans up after the agent unless something keeps it.
     */
    private function retire(AgentContract $agent, TerminalChat $chat, CopyWishData $wish): void
    {
        try {
            $this->agents->retire($agent->id, $wish->lostFiles);
        } catch (CleanUpRefused $refused) {
            $this->notify($chat, $wish, $refused->getMessage());
        }
    }

    /**
     * Gives the one who asked the notice, as work of an agent or as a notification of a user.
     */
    private function notify(TerminalChat $chat, CopyWishData $wish, string $reasons): void
    {
        $kept = [
            'name' => $this->names->nameOf($chat->agent_actor_id),
            'reasons' => $reasons,
        ];

        $message = Str::limit(__('terminals.copies.kept', $kept), self::TEXT_LIMIT - 3);
        $key = "copy-kept:{$chat->id}:{$wish->askedAt}";

        if ($this->agents->exists(AgentFilters::forActors([$wish->askerActorId]))) {
            $notice = new MachineRunNotice($wish->askerActorId, $key, $message);

            $this->events->dispatch(CopyKeptReported::ofNotice($notice));

            return;
        }

        $this->notifications->create(__('terminals.copies.kept_title'), $message, $wish->askerActorId);
    }
}
