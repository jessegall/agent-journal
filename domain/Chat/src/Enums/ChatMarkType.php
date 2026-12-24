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
    case Done = 'done';
    case Failed = 'failed';
    case Activity = 'activity';
    case Stopped = 'stopped';
    case Refused = 'refused';
    case Record = 'record';
    case AgentMessages = 'agent-messages';
    case SubagentMessage = 'subagent-message';
    case AgentChange = 'agent-change';

    /**
     * The icon a mark of this type shows in the chat.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Working => Icon::Activity,
            self::Using => Icon::Command,
            self::Done => Icon::Done,
            self::Failed => Icon::Restart,
            self::Activity => Icon::Activity,
            self::Stopped => Icon::Stop,
            self::AgentChange => Icon::Agents,
            self::Refused => Icon::Stop,
            self::Record => Icon::Records,
            self::AgentMessages, self::SubagentMessage => Icon::Agents,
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
        return [self::Record, self::AgentMessages, self::SubagentMessage];
    }
}
