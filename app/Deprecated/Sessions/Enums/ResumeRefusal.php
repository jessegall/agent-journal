<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

use App\Deprecated\Sessions\StartRemedy;
use App\Deprecated\Sessions\Enums\StartRemedyType;

/**
 * Why a chosen session cannot be continued by a start, in the words Home and the CLI both show.
 *
 * @deprecated
 */
enum ResumeRefusal: string
{
    case SessionMissing = 'session-missing';
    case OtherAgent = 'other-agent';
    case OtherDriver = 'other-driver';
    case OtherContext = 'other-context';
    case OtherWorkspace = 'other-workspace';

    public function label(): string
    {
        return match ($this) {
            self::SessionMissing => 'That session is not one this agent can continue.',
            self::OtherAgent => 'That session belongs to another agent.',
            self::OtherDriver => 'That session ran on another driver; start a new session instead.',
            self::OtherContext => 'That session was for other work; start a new session instead.',
            self::OtherWorkspace => 'That session ran in a different workspace. Start a new session.',
        };
    }

    /**
     * The public explanation of this refusal; a session of another agent reads as one that is unavailable.
     */
    public function explanation(): string
    {
        return match ($this) {
            self::SessionMissing, self::OtherAgent => 'This session is unavailable to resume.',
            self::OtherDriver => 'This session uses a different driver.',
            self::OtherContext => 'This session cannot continue in this work.',
            self::OtherWorkspace => 'This session used a different workspace.',
        };
    }

    public function remedy(): StartRemedy
    {
        return match ($this) {
            self::SessionMissing, self::OtherAgent => StartRemedy::forEveryone(
                StartRemedyType::ChooseSession,
                'Choose an eligible session',
            ),
            self::OtherDriver, self::OtherContext, self::OtherWorkspace => StartRemedy::forEveryone(
                StartRemedyType::StartNewSession,
                'Start a new session',
            ),
        };
    }
}
