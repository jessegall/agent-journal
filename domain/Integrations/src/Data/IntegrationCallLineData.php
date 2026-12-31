<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Models\IntegrationCall;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A call an agent made of an action, as a line of a list.
 */
#[TypeScript]
final class IntegrationCallLineData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $action
     * @param  string  $caller  the agent, and the chat it worked in
     * @param  CallOutcome  $outcome
     * @param  string  $outcomeLabel
     * @param  string  $at
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $action,
        public readonly string $caller,
        public readonly CallOutcome $outcome,
        public readonly string $outcomeLabel,
        public readonly string $at,
    ) {}

    /**
     * One call, by its agent in the chat it was made in.
     *
     * @param  IntegrationCall  $call
     * @param  array<string, string>  $names
     * @param  Collection<string, covariant InboxContract>  $inboxes
     * @return self
     */
    public static function ofCall(
        IntegrationCall $call,
        array $names,
        Collection $inboxes,
    ): self {
        $chat = $call->inbox_id
            ->flatMap(static fn (string $id): Option => Option::fromValue($inboxes->get($id)))
            ->map(static fn (InboxContract $inbox): string => $inbox->label);

        $caller = [$names[$call->actor_id], ...$chat];

        return self::from([
            'id' => $call->id,
            'action' => $call->action,
            'caller' => implode(' · ', $caller),
            'outcome' => $call->outcome,
            'outcomeLabel' => $call->outcome->label(),
            'at' => $call->created_at->toIso8601String(),
        ]);
    }
}
