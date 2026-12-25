<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\OutcomeWriter;

/**
 * Writes in the chat which repositories were allowed and which were not, so the agent goes on.
 */
final readonly class WriteRepositoryAnswer implements Job
{
    public function __construct(public string $requestId) {}

    /**
     * Writes it as the user who answered.
     */
    public function handle(OutcomeWriter $outcomes): void
    {
        foreach (RepositoryRequest::findById($this->requestId) as $request) {
            $record = RecordReference::to(RepositoryRequest::class, $request->id);
            $notice = new RecordNotice($request->actor_id, $record, $request->answerText());

            $outcomes->write($request->inbox_id, $request->account->owner_actor_id, $notice);
        }
    }
}
