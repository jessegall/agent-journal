<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\AccountLimitsData;
use App\Http\Data\UsageData;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How full the context of a chat's agent is, and how much of its account's subscription is used.
 */
#[TypeScript]
final class ChatAgentUsageData extends JournalData
{
    /**
     * @param  Option<UsageData>  $context  none while the agent reports none
     * @param  Option<AccountLimitsData>  $accountLimits  none while none is reported
     */
    public function __construct(
        #[WithCastAndTransformer(OptionCast::class, UsageData::class)]
        public readonly Option $context,
        #[WithCastAndTransformer(OptionCast::class, AccountLimitsData::class)]
        public readonly Option $accountLimits,
    ) {}

    /**
     * Whether there is anything to show.
     */
    public function isReported(): bool
    {
        return $this->context->isDefined() || $this->accountLimits->isDefined();
    }
}
