<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\ActorNameReader;
use App\Http\Data\PageActionData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\DeleteRepositoryGrant\DeleteRepositoryGrantCommand;
use Domain\Integrations\Data\AccountGrantLineData;
use Domain\Integrations\Data\AccountRequestLineData;
use Domain\Integrations\Data\RequestedRepositoryLineData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Models\RepositoryRequest;

/**
 * Reads what others ask of an account, and what they reach with it, for the page of that account.
 */
final readonly class AccountRequestReader
{
    public function __construct(
        private RepositoryDecisionReader $decisions,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
    ) {}

    /**
     * The repositories that wait for an answer.
     *
     * @param  IntegrationAccount  $account
     * @return list<AccountRequestLineData>
     */
    public function requestsOf(IntegrationAccount $account): array
    {
        return RepositoryRequest::query()->forAccount($account->id)->waiting()->oldest('id')->get()
            ->flatMap($this->linesOf(...))
            ->values()
            ->all();
    }

    /**
     * What others reach with it.
     *
     * @param  IntegrationAccount  $account
     * @return list<AccountGrantLineData>
     */
    public function grantsOf(IntegrationAccount $account): array
    {
        return RepositoryGrant::query()->forAccount($account->id)->oldest('id')->get()
            ->map(fn (RepositoryGrant $grant): AccountGrantLineData => new AccountGrantLineData(
                $grant->id,
                $grant->displayName(),
                $grant->inbox_id->map($this->chatNameOf(...))
                    ->getOrElse(__('integrations.account_chats.every_chat')),
                PageActionData::ofCommand(
                    __('integrations.account_chats.stop'),
                    DeleteRepositoryGrantCommand::class,
                    $grant->id,
                ),
            ))
            ->values()
            ->all();
    }

    /**
     * One line for each repository of the request that waits.
     *
     * @param  RepositoryRequest  $request
     * @return list<AccountRequestLineData>
     */
    private function linesOf(RepositoryRequest $request): array
    {
        $line = __('integrations.account_chats.asked_for', [
            'name' => $this->names->nameOrGone($request->actor_id),
            'chat' => $this->chatNameOf($request->inbox_id),
        ]);

        return array_map(
            static fn (RequestedRepositoryLineData $repository): AccountRequestLineData => new AccountRequestLineData(
                "{$request->id} {$repository->repository}",
                $line,
                $repository,
            ),
            $this->decisions->decisionOf($request)->repositories,
        );
    }

    /**
     * The name of the chat.
     */
    private function chatNameOf(string $inboxId): string
    {
        return $this->inboxes->findById($inboxId)
            ->map(static fn (InboxContract $chat): string => $chat->label)
            ->getOrElse('');
    }
}
