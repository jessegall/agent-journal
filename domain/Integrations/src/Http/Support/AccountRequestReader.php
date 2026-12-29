<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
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
        $requests = RepositoryRequest::query()->forAccount($account->id)->waiting()->with('account')->inPartsById()->collect();

        $inboxIds = $requests->pluck('inbox_id')->map(strval(...))->unique()->values()->all();
        $chatNames = $this->decisions->chatNamesOf($inboxIds);
        $actorIds = $requests->pluck('actor_id')->map(strval(...))->unique()->values()->all();
        $names = $this->names->namesOrGone($actorIds);

        return $requests->flatMap($this->linesOf(?, $chatNames, $names))->values()->all();
    }

    /**
     * What others reach with it.
     *
     * @param  IntegrationAccount  $account
     * @return list<AccountGrantLineData>
     */
    public function grantsOf(IntegrationAccount $account): array
    {
        $grants = RepositoryGrant::query()->forAccount($account->id)->inPartsById()->collect();

        $inboxIds = $grants->flatMap(static fn (RepositoryGrant $grant): array => [...$grant->inbox_id]);
        $chatNames = $this->decisions->chatNamesOf($inboxIds->unique()->values()->all());

        return $grants->map(self::lineOfGrant(?, $chatNames))->values()->all();
    }

    /**
     * What one grant gives, with the button that stops it.
     *
     * @param  RepositoryGrant  $grant
     * @param  array<string, string>  $chatNames
     * @return AccountGrantLineData
     */
    private static function lineOfGrant(RepositoryGrant $grant, array $chatNames): AccountGrantLineData
    {
        $chatName = $grant->inbox_id->map(
            static fn (string $inboxId): string => Option::fromArraysValue($chatNames, $inboxId)->getOrElse(''),
        );

        return new AccountGrantLineData(
            $grant->id,
            $grant->displayName(),
            $chatName->getOrElse(__('integrations.account_chats.every_chat')),
            PageActionData::ofCommand(
                __('integrations.account_chats.stop'),
                DeleteRepositoryGrantCommand::class,
                $grant->id,
            ),
        );
    }

    /**
     * One line for each repository of the request that waits.
     *
     * @param  RepositoryRequest  $request
     * @param  array<string, string>  $chatNames
     * @param  array<string, string>  $names  who asked, by their ids
     * @return list<AccountRequestLineData>
     */
    private function linesOf(RepositoryRequest $request, array $chatNames, array $names): array
    {
        $line = __('integrations.account_chats.asked_for', [
            'name' => $names[$request->actor_id],
            'chat' => Option::fromArraysValue($chatNames, $request->inbox_id)->getOrElse(''),
        ]);

        return array_map(
            static fn (RequestedRepositoryLineData $repository): AccountRequestLineData => new AccountRequestLineData(
                "{$request->id} {$repository->repository}",
                $line,
                $repository,
            ),
            $this->decisions->decisionOf($request, $chatNames)->repositories,
        );
    }
}
