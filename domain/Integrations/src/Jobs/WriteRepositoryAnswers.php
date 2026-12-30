<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\OutcomeWriter;

/**
 * Writes in the chat which repositories were allowed and which were not, so the agents that asked go on.
 */
final readonly class WriteRepositoryAnswers implements Job
{
    /**
     * @param  string  $inboxId  the chat they were asked in
     * @param  string  $userId  the user whose accounts were asked for
     * @param  list<string>  $requestIds
     */
    public function __construct(public string $inboxId, public string $userId, public array $requestIds) {}

    /**
     * Writes one message for all of them, as the user who answered.
     */
    public function handle(OutcomeWriter $outcomes): void
    {
        $requests = RepositoryRequest::query()->whereKey($this->requestIds)->orderBy('id')->get();

        $outcomes->writeTogether($this->inboxId, $this->userId, $requests->map(self::noticeOf(...))->values()->all());
    }

    /**
     * What came of the request, for the agent that asked.
     */
    private static function noticeOf(RepositoryRequest $request): RecordNotice
    {
        $record = RecordReference::to(RepositoryRequest::class, $request->id);

        return new RecordNotice($request->actor_id, $record, $request->answerText());
    }
}
