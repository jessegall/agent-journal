<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\AudienceReader;
use App\Engine\Records\Dto\Audience;
use App\Enums\Icon;
use App\Http\Data\ReceiverChoiceData;
use App\Http\Data\ReceiverGroupData;
use App\Http\Dto\RecordReceiver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The agents, the users and the projects as the choices of a dialog.
 */
#[Scoped]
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
     * @param  Option<string>  $ownerId
     * @return list<ReceiverGroupData>
     */
    public function receivers(Option $ownerId = new None()): array
    {
        $chats = array_map(self::chatChoice(...), $this->agentsBeside($ownerId));
        $users = [];

        foreach ($this->users->all() as $user) {
            if ($ownerId->select($user->actorId())->isEmpty()) {
                $users[] = $this->userChoice($user);
            }
        }

        return self::groupsWithChoices([[__('core.receivers.chats'), $chats], [__('core.receivers.users'), $users]]);
    }

    /**
     * Who a record can be shared with: each project whole, then each agent by its name, and at the end who finds it
     * already but is not offered, such as a child agent. The one that has it is left out.
     *
     * @param  list<Audience>  $shared  with whom it is shared now
     * @param  Option<string>  $ownerId
     * @return list<ReceiverGroupData>
     */
    public function audiences(array $shared, Option $ownerId = new None()): array
    {
        $offered = $this->audiences->offered();
        $names = $this->audiences->namesOf([...$offered, ...$shared]);

        $projects = array_map(self::audienceChoice(?, $names), $offered);

        $agents = array_map(self::agentChoice(...), $this->agentsBeside($ownerId));
        $others = self::othersAmong($shared, [...$projects, ...$agents], $names);

        return self::groupsWithChoices([
            [__('core.receivers.whole_project'), self::marked($projects, $shared)],
            [__('core.receivers.agents'), self::marked([...$agents, ...$others], $shared)],
        ]);
    }

    /**
     * Those it is shared with that are not among the choices, such as a child agent, each as a choice.
     *
     * @param  list<Audience>  $shared
     * @param  list<ReceiverChoiceData>  $choices
     * @param  array<string, string>  $names  by the id of the project or the actor
     * @return list<ReceiverChoiceData>
     */
    private static function othersAmong(array $shared, array $choices, array $names): array
    {
        $offered = array_column($choices, 'value');
        $others = [];

        foreach ($shared as $audience) {
            if (! in_array($audience->toText(), $offered, true)) {
                $others[] = self::audienceChoice($audience, $names);
            }
        }

        return $others;
    }

    /**
     * The choices, chosen when the record is shared with them.
     *
     * @param  list<ReceiverChoiceData>  $choices
     * @param  list<Audience>  $shared
     * @return list<ReceiverChoiceData>
     */
    private static function marked(array $choices, array $shared): array
    {
        $chosen = array_map(static fn (Audience $audience): string => $audience->toText(), $shared);
        $marked = [];

        foreach ($choices as $choice) {
            $marked[] = $choice->chosenWhen(in_array($choice->value, $chosen, true));
        }

        return $marked;
    }

    /**
     * The agent by its chat, with its name beside it; by its name while it has no chat.
     */
    private static function chatChoice(RecordReceiver $agent): ReceiverChoiceData
    {
        foreach ($agent->chat as $chat) {
            return ReceiverChoiceData::ofAgent($agent->actorId, $chat, $agent->name, $agent->mark);
        }

        return ReceiverChoiceData::ofAgent($agent->actorId, $agent->name, __('core.receivers.no_chat'), $agent->mark);
    }

    /**
     * The agent by its name, with its chat beside it.
     */
    private static function agentChoice(RecordReceiver $agent): ReceiverChoiceData
    {
        $value = Audience::ofActor($agent->actorId)->toText();
        $chat = $agent->chat->getOrElse(__('core.receivers.no_chat'));

        return ReceiverChoiceData::ofAgent($value, $agent->name, $chat, $agent->mark);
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
        $name = $names[$audience->id] ?? __('core.receivers.gone');
        $icon = $audience->isProject() ? Icon::Project : Icon::Agents;

        return ReceiverChoiceData::withIcon($audience->toText(), $name, $icon);
    }

    /**
     * Every agent but the one that has the record.
     *
     * @param  Option<string>  $ownerId
     * @return list<RecordReceiver>
     */
    private function agentsBeside(Option $ownerId = new None()): array
    {
        $agents = [];

        foreach ($this->receivers->all() as $agent) {
            if ($ownerId->select($agent->actorId)->isEmpty()) {
                $agents[] = $agent;
            }
        }

        return $agents;
    }

    /**
     * The user as a choice, the viewer with that it is the viewer.
     */
    private function userChoice(Actor $user): ReceiverChoiceData
    {
        $choice = ReceiverChoiceData::withIcon($user->actorId(), $user->name(), Icon::User);

        $viewerId = $this->current->actor()->actorId();

        if ($user->actorId() === $viewerId) {
            return $choice->withDetail(__('core.list.owner_groups.you'));
        }

        return $choice;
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
                $filled[] = ReceiverGroupData::from([
                    'title' => $title,
                    'choices' => $choices,
                ]);
            }
        }

        return $filled;
    }
}
