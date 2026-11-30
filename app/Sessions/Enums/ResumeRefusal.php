<?php

declare(strict_types=1);

namespace App\Sessions\Enums;

use App\Sessions\StartRemedy;

/**
 * Why a chosen conversation cannot be continued by a start, in the words Home and the CLI both show.
 */
enum ResumeRefusal: string
{
    case ConversationMissing = 'conversation-missing';
    case OtherAgent = 'other-agent';
    case OtherDriver = 'other-driver';
    case OtherContext = 'other-context';
    case OtherWorkspace = 'other-workspace';

    public function label(): string
    {
        return match ($this) {
            self::ConversationMissing => 'That conversation is not one this agent can continue.',
            self::OtherAgent => 'That conversation belongs to another agent.',
            self::OtherDriver => 'That conversation ran on another driver; start a new conversation instead.',
            self::OtherContext => 'That conversation was for other work; start a new conversation instead.',
            self::OtherWorkspace => 'That conversation ran in a different workspace. Start a new conversation.',
        };
    }

    /**
     * The public explanation of this refusal; a conversation of another agent reads as one that is unavailable.
     */
    public function explanation(): string
    {
        return match ($this) {
            self::ConversationMissing, self::OtherAgent => 'This conversation is unavailable to resume.',
            self::OtherDriver => 'This conversation uses a different driver.',
            self::OtherContext => 'This conversation cannot continue in this work.',
            self::OtherWorkspace => 'This conversation used a different workspace.',
        };
    }

    public function remedy(): StartRemedy
    {
        return match ($this) {
            self::ConversationMissing, self::OtherAgent => StartRemedy::forEveryone(
                StartRemedyType::ChooseConversation,
                'Choose an eligible conversation',
            ),
            self::OtherDriver, self::OtherContext, self::OtherWorkspace => StartRemedy::forEveryone(
                StartRemedyType::StartNewConversation,
                'Start a new conversation',
            ),
        };
    }
}
