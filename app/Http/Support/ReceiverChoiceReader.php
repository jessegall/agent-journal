<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Records\AudienceReader;
use App\Engine\Records\Dto\Audience;
use App\Enums\Icon;
use App\Http\Data\ReceiverChoiceData;
use App\Http\Data\ReceiverGroupData;
use App\Http\Dto\RecordReceiver;

/**
 * The agents, the users and the projects as the choices of a dialog.
 */
final readonly class ReceiverChoiceReader
{
    public function __construct(
        private RecordReceiverReader $receivers,
        private AudienceReader $audiences,
        private UserReader $users,
        private CurrentActor $current,
    ) {}

    /**
     * Who a record can go to: each agent by its chat, then each user. The one that has it is left out.
     *
     * @param  string  $ownerId
     * @return list<ReceiverGroupData>
     */
    public function receivers(string $ownerId): array
    {
        $agents = $this->agentsBeside($ownerId);
        $withoutChat = __('core.receivers.no_chat');

        $chats = array_map(static fn (RecordReceiver $agent): ReceiverChoiceData => ReceiverChoiceData::ofAgent(
            $agent->actorId,
            $agent->chat->getOrElse($agent->name),
            $agent->chat->isDefined() ? $agent->name : $withoutChat,
            $agent->mark,
        ), $agents);

        $users = array_filter(
            $this->users->all(),
            static fn (Actor $user): bool => $user->actorId() !== $ownerId,
        );

        return self::groupsWithChoices([
            [__('core.receivers.chats'), $chats],
            [__('core.receivers.users'), array_map($this->userChoice(...), array_values($users))],
        ]);
    }

    /**
     * Who a record can be shared with: each project whole, then each agent by its name, and at the end who finds it
     * already but is not offered, such as a subagent. The one that has it is left out.
     *
     * @param  string  $ownerId
     * @param  list<Audience>  $shared  with whom it is shared now
     * @return list<ReceiverGroupData>
     */
    public function audiences(string $ownerId, array $shared): array
    {
        $offered = $this->audiences->offered();
        $names = $this->audiences->namesOf([...$offered, ...$shared]);

        $projects = array_map(
            static fn (Audience $project): ReceiverChoiceData => self::audienceChoice($project, $names),
            $offered,
        );

        $agents = array_map(static fn (RecordReceiver $agent): ReceiverChoiceData => ReceiverChoiceData::ofAgent(
            Audience::ofActor($agent->actorId)->toText(),
            $agent->name,
            $agent->chat->getOrElse(__('core.receivers.no_chat')),
            $agent->mark,
        ), $this->agentsBeside($ownerId));

        $known = array_column([...$projects, ...$agents], 'value');

        foreach ($shared as $audience) {
            if (in_array($audience->toText(), $known, true)) {
                continue;
            }

            $agents[] = self::audienceChoice($audience, $names);
        }

        $chosen = array_map(static fn (Audience $audience): string => $audience->toText(), $shared);

        $marked = static fn (ReceiverChoiceData $choice): ReceiverChoiceData => $choice->chosenWhen(
            in_array($choice->value, $chosen, true),
        );

        return self::groupsWithChoices([
            [__('core.receivers.whole_project'), array_map($marked, $projects)],
            [__('core.receivers.agents'), array_map($marked, $agents)],
        ]);
    }

    /**
     * The project or the actor as a choice with its icon.
     *
     * @param  Audience  $audience
     * @param  array<string, string>  $names  by the id of the project or the actor
     * @return ReceiverChoiceData
     */
    private static function audienceChoice(Audience $audience, array $names): ReceiverChoiceData
    {
        return ReceiverChoiceData::withIcon(
            $audience->toText(),
            $names[$audience->id] ?? __('core.receivers.gone'),
            $audience->isProject() ? Icon::Project : Icon::Agents,
        );
    }

    /**
     * Every agent but the one that has the record.
     *
     * @param  string  $ownerId
     * @return list<RecordReceiver>
     */
    private function agentsBeside(string $ownerId): array
    {
        return array_values(array_filter(
            $this->receivers->all(),
            static fn (RecordReceiver $agent): bool => $agent->actorId !== $ownerId,
        ));
    }

    /**
     * The user as a choice, the viewer with that it is the viewer.
     */
    private function userChoice(Actor $user): ReceiverChoiceData
    {
        $choice = ReceiverChoiceData::withIcon($user->actorId(), $user->name(), Icon::User);

        return $user->actorId() === $this->current->actor()->actorId()
            ? $choice->withDetail(__('core.list.owner_groups.you'))
            : $choice;
    }

    /**
     * The groups that hold any choice, each with its title.
     *
     * @param  list<array{string, list<ReceiverChoiceData>}>  $groups
     * @return list<ReceiverGroupData>
     */
    private static function groupsWithChoices(array $groups): array
    {
        $filled = [];

        foreach ($groups as [$title, $choices]) {
            if ($choices !== []) {
                $filled[] = new ReceiverGroupData($title, $choices);
            }
        }

        return $filled;
    }
}
