<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;

/**
 * What an actor is doing, as a chat mark shows it.
 */
enum ChatMarkType: string
{
    use ComparesSelf;
    case Working = 'working';
    case Using = 'using';
    case Activity = 'activity';
    case Refused = 'refused';
    case Record = 'record';
    case AgentMessages = 'agent-messages';
    case WorkMessage = 'work-message';
    case AgentChange = 'agent-change';
    case BulkMessage = 'bulk-message';

    /**
     * The icon a mark of this type shows in the chat.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Working => Icon::Activity,
            self::Using => Icon::Command,
            self::Activity => Icon::Activity,
            self::AgentChange => Icon::Agents,
            self::Refused => Icon::Stop,
            self::Record => Icon::Records,
            self::AgentMessages, self::WorkMessage, self::BulkMessage => Icon::Agents,
        };
    }

    /**
     * What a mark of this type says when it has no words of its own.
     */
    public function label(): string
    {
        return match ($this) {
            self::Working => __('chat.mark_type.working'),
            self::Using => __('chat.mark_type.using'),
            self::Activity => __('chat.mark_type.activity'),
            self::Refused => __('chat.mark_type.refused'),
            self::Record => __('chat.mark_type.record'),
            self::AgentMessages => __('chat.mark_type.agent_messages'),
            self::WorkMessage => __('chat.mark_type.work_message'),
            self::AgentChange => __('chat.mark_type.agent_change'),
            self::BulkMessage => __('chat.mark_type.bulk_message'),
        };
    }

    /**
     * The types that show a step an agent took, of which only the newest are kept.
     *
     * @return list<self>
     */
    public static function steps(): array
    {
        return [self::Activity, self::Using];
    }

    /**
     * The types whose line shows records outside the mark, such as a card or the messages of a box, which change while
     * the mark stays as it is.
     *
     * @return list<self>
     */
    public static function recordTypes(): array
    {
        return [self::Record, self::AgentMessages, self::WorkMessage, self::BulkMessage];
    }
}
