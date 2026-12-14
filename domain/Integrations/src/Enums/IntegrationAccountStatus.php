<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\StateTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an account stands: waiting for its token, or connected with it.
 */
#[TypeScript]
enum IntegrationAccountStatus: string
{
    use ComparesSelf;
    case Waiting = 'waiting';
    case Connected = 'connected';

    /**
     * The word an account's reader names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => __('integrations.account_status.label.waiting_for_its'),
            self::Connected => __('integrations.account_status.label.connected'),
        };
    }

    /**
     * The tone an account's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting => StateTone::Waiting,
            self::Connected => StateTone::Good,
        };
    }

    /**
     * Whether an account in this status can clone its repositories.
     */
    public function canClone(): bool
    {
        return $this === self::Connected;
    }
}
