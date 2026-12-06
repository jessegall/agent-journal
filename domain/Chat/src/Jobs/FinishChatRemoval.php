<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Agents\AgentStopService;
use App\Agents\Models\AgentSession;
use App\Bus\Dtos\TransactionOptions;
use App\Bus\Transaction;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Message;
use App\Messages\Models\Upload;
use App\Records\LinkRemoval;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Domain\Chat\Exceptions\ChatRemovalUnfinished;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;

final class FinishChatRemoval implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * @param  list<string>  $inboxIds
     * @param  list<string>  $agentIds
     */
    public function __construct(public readonly array $inboxIds, public readonly array $agentIds) {}

    public function handle(
        AgentStopService $stops,
        Transaction $transaction,
        LinkRemoval $links,
        FileService $files,
    ): void {
        AgentSession::query()->ofAgents($this->agentIds)->running()->chunkById(
            100,
            fn (Collection $sessions) => $this->finishAll($stops, $sessions),
        );

        if (AgentSessionResolver::isAnyRunningFor($this->agentIds)->resolve()) {
            throw ChatRemovalUnfinished::sessionStillRunning();
        }

        $transaction->run(fn () => $this->purge($links, $files), TransactionOptions::plain());
    }

    private function purge(LinkRemoval $links, FileService $files): void
    {
        $inboxes = Inbox::locked()->whereKey($this->inboxIds)->oldestFirst()->get();
        $messages = Message::query()->inInboxes($this->inboxIds);
        $uploads = Upload::query()->acrossActors()->ofMessages($messages);

        $uploads->chunkById(100, fn (Collection $records) => $this->deleteUploads($records, $links, $files));

        $messages->chunkById(100, fn ($records) => $links->forgetModels(array_values($records->all())));
        $links->forgetModels(array_values($inboxes->all()));

        Inbox::query()->whereKey($inboxes->modelKeys())->delete();
    }

    /**
     * @param  Collection<int, AgentSession>  $sessions
     */
    private function finishAll(AgentStopService $stops, Collection $sessions): void
    {
        foreach ($sessions as $session) {
            $stops->finish($session->id);
        }
    }

    /**
     * @param  Collection<int, Upload>  $uploads
     */
    private function deleteUploads(Collection $uploads, LinkRemoval $links, FileService $files): void
    {
        foreach ($uploads as $upload) {
            $file = FilePath::in(RootFolder::Uploads, $upload->stored_path);

            $files->delete($file);
            $links->forgetModels([$upload]);
        }
    }
}
