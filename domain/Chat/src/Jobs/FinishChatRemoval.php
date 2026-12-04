<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Agents\AgentStopService;
use App\Agents\Models\AgentSession;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Message;
use App\Messages\Models\Upload;
use App\Records\LinkRemoval;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Queue\Queueable;
use LogicException;

final class FinishChatRemoval implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * @param list<string> $inboxIds
     * @param list<string> $agentIds
     */
    public function __construct(public readonly array $inboxIds, public readonly array $agentIds) {}

    public function handle(AgentStopService $stops, DatabaseManager $database, LinkRemoval $links, Files $files): void
    {
        foreach (AgentSession::query()->ofAgents($this->agentIds)->running()->lazyById(100) as $session) {
            $stops->finish($session->id);
        }

        if (AgentSession::query()->ofAgents($this->agentIds)->running()->exists()) {
            throw new LogicException('A chat agent still has a running session.');
        }

        $database->transaction(function () use ($links, $files): void {
            $inboxes = Inbox::query()->whereKey($this->inboxIds)->orderBy('id')->lockForUpdate()->get();
            $messages = Message::query()->inInboxes($inboxes->modelKeys());

            $uploads = Upload::query()->acrossActors()->whereIn('message_id', (clone $messages)->select('id'));

            foreach ($uploads->lazyById(100) as $upload) {
                $file = FilePath::in(Place::Uploads, $upload->stored_path);

                $files->delete($file);
                $links->forgetModels([$upload]);
            }

            $messages->chunkById(100, fn ($rows) => $links->forgetModels($rows->all()));
            $links->forgetModels($inboxes->all());

            Inbox::query()->whereKey($inboxes->modelKeys())->delete();
        });
    }
}
