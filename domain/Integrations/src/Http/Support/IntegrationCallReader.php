<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Data\IntegrationCallLineData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Illuminate\Support\Collection;

/**
 * Reads the calls of an integration as lines, the newest first.
 */
final readonly class IntegrationCallReader
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * The calls of the integration.
     *
     * @param  IntegrationAccount  $account
     * @return ModelQuery<IntegrationCall>
     */
    public function callsOf(IntegrationAccount $account): ModelQuery
    {
        return IntegrationCall::query()->forAccount($account->id)->newestFirst()->with('inbox');
    }

    /**
     * The calls as lines, with the names of their agents and chats.
     *
     * @param  Collection<int, IntegrationCall>  $calls
     * @return list<IntegrationCallLineData>
     */
    public function linesOf(Collection $calls): array
    {
        $names = $this->names->namesOfOwners($calls);

        return $calls
            ->map(static fn (IntegrationCall $call): IntegrationCallLineData => self::lineOf($call, $names))
            ->values()
            ->all();
    }

    /**
     * One call, by its agent in the chat it was made in.
     *
     * @param  IntegrationCall  $call
     * @param  array<string, string>  $names
     * @return IntegrationCallLineData
     */
    private static function lineOf(IntegrationCall $call, array $names): IntegrationCallLineData
    {
        $chat = Option::fromValue($call->inbox)
            ->map(static fn (Inbox $inbox): string => $inbox->label)
            ->getOrElse('');

        return new IntegrationCallLineData(
            id: $call->id,
            action: $call->action,
            place: implode(' · ', array_filter([$names[$call->actor_id], $chat])),
            outcome: $call->outcome,
            outcomeLabel: $call->outcome->label(),
            at: $call->created_at->toIso8601String(),
        );
    }
}
