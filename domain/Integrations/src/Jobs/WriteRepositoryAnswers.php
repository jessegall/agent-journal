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
     * @param  list<string>  $requestIds  all of one chat
     */
    public function __construct(public array $requestIds) {}

    /**
     * Writes one message for each user whose accounts were asked for, as that user.
     */
    public function handle(OutcomeWriter $outcomes): void
    {
        $requests = RepositoryRequest::query()->whereKey($this->requestIds)->with('account')->orderBy('id')->get();
        $ofUsers = $requests->groupBy(static fn (RepositoryRequest $request): string => $request->account->owner_actor_id);

        foreach ($ofUsers as $userId => $answered) {
            $notices = $answered->map(self::noticeOf(...))->values()->all();

            $outcomes->writeTogether($answered->firstOrFail()->inbox_id, $userId, $notices);
        }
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
