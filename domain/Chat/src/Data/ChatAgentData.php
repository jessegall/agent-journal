<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\AccountLimitsData;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\UsageData;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Data\Builders\ChatAgentDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent of a chat as its menu shows it: its name, its driver's mark, its driver and model, its page, what it
 * runs on and the settings of other domains, such as its project.
 */
#[Buildable]
#[TypeScript]
final class ChatAgentData extends JournalData implements Contextual
{
    use ChatAgentDataBuilder;

    /**
     * @param  string  $actorId
     * @param  string  $name
     * @param  DriverMarkData  $mark
     * @param  string  $line
     * @param  string  $href
     * @param  list<ReaderSettingData>  $settings  what other domains let you set
     * @param  Option<ChatAgentChoicesData>  $choices  its account, model and effort; none for an agent whose driver keeps them
     * @param  Option<MenuReferenceData>  $contextMenu  the agent's own menu
     * @param  Option<string>  $settingsNote  what the menu says in place of the settings its driver cannot change
     * @param  Option<UsageData>  $context  how full the agent's context is; none while it reports none
     * @param  Option<AccountLimitsData>  $accountLimits  the limits of the subscription of its account; none while none is reported
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        public readonly DriverMarkData $mark,
        public readonly string $line,
        public readonly string $href,
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $settings,
        #[WithCastAndTransformer(OptionCast::class, ChatAgentChoicesData::class)]
        public readonly Option $choices,
        public readonly Option $contextMenu,
        public readonly Option $settingsNote,
        #[WithCastAndTransformer(OptionCast::class, UsageData::class)]
        public readonly Option $context,
        #[WithCastAndTransformer(OptionCast::class, AccountLimitsData::class)]
        public readonly Option $accountLimits,
    ) {}
}
