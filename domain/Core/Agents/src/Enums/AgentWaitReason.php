<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\Enums\ProviderTrouble;

/**
 * What an agent waits for before it goes on, each with what happens next.
 */
enum AgentWaitReason: string
{
    use ComparesSelf;

    /**
     * Its start is asked for, and no worker took it yet.
     */
    case ToBegin = 'to_begin';
    case Place = 'place';
    case Folder = 'folder';
    case Machine = 'machine';
    case ProviderBusy = 'provider_busy';
    case ProviderUnreachable = 'provider_unreachable';
    case ProviderSilent = 'provider_silent';

    /**
     * Every model and account the agent may use was tried.
     */
    case AllBusy = 'all_busy';

    /**
     * The wait for a provider in this trouble.
     */
    public static function ofTrouble(ProviderTrouble $trouble): self
    {
        return match ($trouble) {
            ProviderTrouble::Overloaded, ProviderTrouble::TooManyRequests => self::ProviderBusy,
            ProviderTrouble::Unreachable => self::ProviderUnreachable,
            ProviderTrouble::Silent => self::ProviderSilent,
        };
    }

    /**
     * What happens after the wait.
     */
    public function next(): WaitNext
    {
        return match ($this) {
            self::ToBegin, self::Place, self::Folder, self::Machine => WaitNext::StartsByItself,
            self::ProviderBusy, self::ProviderUnreachable => WaitNext::TriesAgain,
            self::ProviderSilent => WaitNext::KeepsWaiting,
            self::AllBusy => WaitNext::TriesEachHalfMinute,
        };
    }
}
