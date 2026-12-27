<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Integrations\Models\RepositoryRequest;

/**
 * Docks what the user of an account is asked in the chat it is for.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockRepositoryRequest implements Job
{
    public function __construct(public string $requestId) {}

    /**
     * Docks a new request; one that something was added to comes back when it was closed.
     */
    public function handle(ChatApi $chat): void
    {
        foreach (RepositoryRequest::findById($this->requestId) as $request) {
            $record = RecordReference::to(RepositoryRequest::class, $request->id);

            if (count($request->repositories) === 1) {
                $chat->dockRecord($request->inbox_id, $record);
            } else {
                $chat->createDockItem($request->inbox_id, $record);
            }
        }
    }
}
