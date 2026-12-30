<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Enums\OwnerGroupRank;
use Override;

/**
 * What the records of some actors stand under in a list: a chat with the agent in it, or a group such as the users.
 */
final readonly class OwnerGroup implements InstanceComparator
{
    use ComparesInstances;

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  OwnerGroupRank  $rank
     * @param  Icon  $icon
     * @param  list<PageActionData>  $actions  where its chat and its agent open
     * @param  bool  $isGone  whether its agent was deleted
     * @param  Option<string>  $detail  who works there, beside its name
     * @param  Option<DriverMarkData>  $mark  the mark of the agent's driver, in place of the icon
     * @param  Option<OwnerGroupAgent>  $agent  the one whose records do not name it, as the group does already
     */
    public function __construct(
        public string $key,
        public string $label,
        public OwnerGroupRank $rank,
        public Icon $icon,
        public array $actions = [],
        public bool $isGone = false,
        public Option $detail = new None(),
        public Option $mark = new None(),
        public Option $agent = new None(),
    ) {}

    /**
     * What stands under a chat with an agent in it.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  string  $detail  who works there, beside its name
     * @param  OwnerGroupAgent  $agent
     * @param  list<PageActionData>  $actions  where the chat and its agent open
     * @return self
     */
    public static function ofChat(
        string $key,
        string $label,
        string $detail,
        OwnerGroupAgent $agent,
        array $actions,
    ): self {
        return new self(
            key: $key,
            label: $label,
            rank: OwnerGroupRank::Chat,
            icon: Icon::Speech,
            actions: $actions,
            detail: new Some($detail),
            agent: new Some($agent),
        );
    }

    /**
     * What others shared with the agent, each record naming where it comes from.
     */
    public static function sharedWith(OwnerGroupAgent $agent): self
    {
        $label = __('core.list.shared_with.one', ['name' => $agent->name]);

        return new self('shared', $label, OwnerGroupRank::Shared, Icon::Invite);
    }

    /**
     * What nobody has yet.
     */
    public static function unassigned(): self
    {
        $label = __('core.list.owner_groups.unassigned');

        return new self('unassigned', $label, OwnerGroupRank::Unassigned, Icon::Unassigned);
    }

    /**
     * What users have, each record naming its own.
     */
    public static function ofUsers(): self
    {
        return new self('users', __('core.list.owner_groups.users'), OwnerGroupRank::Users, Icon::User);
    }

    /**
     * What belongs to agents without a chat, each record naming its own.
     */
    public static function withoutChat(): self
    {
        $label = __('core.list.owner_groups.without_chat');

        return new self('no-chat', $label, OwnerGroupRank::WithoutChat, Icon::Speech);
    }

    /**
     * What belongs to owners that are in no enabled domain.
     */
    public static function ofOthers(): self
    {
        return new self('others', __('core.list.owner_groups.others'), OwnerGroupRank::WithoutChat, Icon::Agents);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self && $other->key === $this->key;
    }

    /**
     * Whether it is a chat.
     */
    public function isChat(): bool
    {
        return $this->rank->is(OwnerGroupRank::Chat);
    }

    /**
     * The name of the chat; none for a group that is no chat.
     *
     * @return Option<string>
     */
    public function chatName(): Option
    {
        return Option::when($this->isChat(), $this->label);
    }

    /**
     * Whether the records of the actor name it, as the group does not.
     */
    public function isNamedOnRecords(string $actorId): bool
    {
        return $this->agent->filter(
            static fn (OwnerGroupAgent $agent): bool => $agent->actorId === $actorId,
        )->isEmpty();
    }

    /**
     * The group with the mark of the driver of its agent.
     */
    public function withMark(DriverMarkData $mark): self
    {
        return clone ($this, ['mark' => new Some($mark)]);
    }

    /**
     * The group as what a deleted agent left.
     */
    public function leftBehind(): self
    {
        return clone ($this, [
            'isGone' => true,
            'icon' => Icon::Agents,
        ]);
    }

    /**
     * The group with the action before its others.
     */
    public function withFirstAction(PageActionData $action): self
    {
        return clone ($this, ['actions' => [$action, ...$this->actions]]);
    }

    /**
     * Whether the group holds what is shared by all.
     */
    public function isShared(): bool
    {
        return $this->rank->is(OwnerGroupRank::Shared);
    }

    /**
     * The agent whose records stand under the group; none for a group without one, and once it was deleted.
     *
     * @return Option<OwnerGroupAgent>
     */
    public function presentAgent(): Option
    {
        return $this->agent->filterNot(fn (): bool => $this->isGone);
    }
}
