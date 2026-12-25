<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AskForChatRepository;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Jobs\DockRepositoryRequest;
use Domain\Integrations\Jobs\NotifyUserOfRepositoryRequest;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\RepositoryLenderReader;
use Generator;

#[Handles(AskForChatRepositoryCommand::class)]
final readonly class AskForChatRepositoryHandler extends CommandHandler
{
    public function __construct(private RepositoryLenderReader $lenders) {}

    /**
     * Asks once, in the chat and with a notification; nothing when nobody else's account is needed.
     *
     * @param  ChatRepository  $repository
     * @param  Actor  $actor
     * @return Generator<mixed, DockRepositoryRequest|NotifyUserOfRepositoryRequest, mixed, void>
     */
    public function handle(ChatRepository $repository, Actor $actor): Generator
    {
        foreach ($this->lenders->lenderOf($repository) as $account) {
            foreach ($repository->address() as $address) {
                if ($this->lenders->requestFor($repository, $account)->isDefined()) {
                    return;
                }

                $waiting = RequestedRepositoryData::waiting($address, canWrite: true);
                $request = RepositoryRequest::create($actor, $account, $repository->inbox_id, $waiting);

                yield new DockRepositoryRequest($request->id);
                yield new NotifyUserOfRepositoryRequest($request->id);
            }
        }
    }
}
