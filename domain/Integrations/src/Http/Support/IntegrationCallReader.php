<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Data\IntegrationCallLineData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Illuminate\Support\Collection;

/**
 * Reads the calls of an integration as lines, the newest first.
 */
final readonly class IntegrationCallReader
{
    public function __construct(
        private ActorNameReader $names,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The calls of the integration.
     *
     * @param  IntegrationAccount  $account
     * @return ModelQuery<IntegrationCall>
     */
    public function callsOf(IntegrationAccount $account): ModelQuery
    {
        return IntegrationCall::query()->forAccount($account->id)->newestFirst();
    }

    /**
     * The calls as lines, with the names of their agents and chats.
     *
     * @param  Collection<int, IntegrationCall>  $calls
     * @return list<IntegrationCallLineData>
     */
    public function linesOf(Collection $calls): array
    {
        $names = $this->names->namesOfOwnersOrGone($calls);
        $inboxIds = [];

        foreach ($calls as $call) {
            $inboxIds = [...$inboxIds, ...$call->inbox_id];
        }

        $inboxes = $this->inboxes->findMany(InboxFilters::all()->only(...array_values(array_unique($inboxIds))));

        return $calls
            ->map(self::lineOf(?, $names, $inboxes))
            ->values()
            ->all();
    }

    /**
     * One call, by its agent in the chat it was made in.
     *
     * @param  IntegrationCall  $call
     * @param  array<string, string>  $names
     * @param  Collection<string, covariant InboxContract>  $inboxes
     * @return IntegrationCallLineData
     */
    private static function lineOf(
        IntegrationCall $call,
        array $names,
        Collection $inboxes,
    ): IntegrationCallLineData {
        $chat = $call->inbox_id
            ->flatMap(static fn (string $id): Option => Option::fromValue($inboxes->get($id)))
            ->map(static fn (InboxContract $inbox): string => $inbox->label);

        $caller = [$names[$call->actor_id], ...$chat];

        return IntegrationCallLineData::from([
            'id' => $call->id,
            'action' => $call->action,
            'caller' => implode(' · ', $caller),
            'outcome' => $call->outcome,
            'outcomeLabel' => $call->outcome->label(),
            'at' => $call->created_at->toIso8601String(),
        ]);
    }
}
