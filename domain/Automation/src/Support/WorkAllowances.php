<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Automation\Dto\ServiceAllowance;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Collection;

/**
 * Finds what the automations behind the turn of an agent allow. A turn that is also about something else, such as a
 * message of a user, is allowed nothing, as nobody can tell which of the two a change is for.
 */
final readonly class WorkAllowances
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private LinkReader $links,
    ) {}

    /**
     * What every automation behind the agent's running turn allows.
     *
     * @param  string  $actorId
     * @return list<ServiceAllowance>
     */
    public function of(string $actorId): array
    {
        $messageIds = $this->agents->messagesOfTurn($actorId);

        if ($messageIds === []) {
            return [];
        }

        $runIds = $this->runsBehind($messageIds);

        if (count($runIds) !== count($messageIds)) {
            return [];
        }

        $automations = Automation::query()
            ->whereIn('id', AutomationRun::query()->whereKey(array_unique($runIds))->select('automation_id'))
            ->get();

        return self::sharedBy($automations);
    }

    /**
     * The run behind each of the messages, by the message; one that no run wrote is left out.
     *
     * @param  list<string>  $messageIds
     * @return array<string, string>
     */
    private function runsBehind(array $messageIds): array
    {
        $runIds = [];

        foreach ($this->links->subjectsOfAll(Message::class, $messageIds) as $messageId => $subjects) {
            foreach ($subjects as $subject) {
                if ($subject->isOf(AutomationRun::class)) {
                    $runIds[$messageId] = $subject->id;
                }
            }
        }

        $others = array_values(array_diff($messageIds, array_keys($runIds)));

        return [...$runIds, ...$this->runsThatStartedFor($others)];
    }

    /**
     * The run that started a subagent, by the message that gave it its work: the first one of the inbox the run made.
     *
     * @param  list<string>  $messageIds
     * @return array<string, string>
     */
    private function runsThatStartedFor(array $messageIds): array
    {
        if ($messageIds === []) {
            return [];
        }

        $runIds = [];

        foreach ($this->inboxes->messageHeaders(MessageFilters::acrossInboxes()->only($messageIds)) as $message) {
            $receipt = RecordReference::to(Inbox::class, $message->inboxId)->toText();
            $run = AutomationRun::query()->where('receipt', $receipt)->option();

            foreach ($run->filter(fn (): bool => $this->opensItsInbox($message)) as $found) {
                $runIds[$message->id] = $found->id;
            }
        }

        return $runIds;
    }

    /**
     * Whether nothing was written in the inbox before the message.
     */
    private function opensItsInbox(MessageHeader $message): bool
    {
        $first = $this->inboxes->messageHeaders(MessageFilters::inInbox($message->inboxId)->first(1))->first();

        return $first?->id === $message->id;
    }

    /**
     * What each of the automations allows, as long as it may still do its work.
     *
     * @param  Collection<int, Automation>  $automations
     * @return list<ServiceAllowance>
     */
    private static function sharedBy(Collection $automations): array
    {
        $shared = [];

        foreach ($automations->values() as $index => $automation) {
            $allowed = [];

            foreach (self::allowancesOf($automation) as $allowance) {
                $allowed[$allowance->reference] = $allowance;
            }

            $shared = $index === 0 ? $allowed : array_intersect_key($shared, $allowed);
        }

        return array_values($shared);
    }

    /**
     * What the automation allows; nothing while it waits for its approval.
     *
     * @return list<ServiceAllowance>
     */
    private static function allowancesOf(Automation $automation): array
    {
        if (! $automation->decision->permitsWork()) {
            return [];
        }

        return $automation->services()->allowances();
    }
}
