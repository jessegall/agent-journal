<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Domain\Integrations\Commands\SetUpdateUse\SetUpdateUseCommand;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Models\IntegrationAccount;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether updates of the journal use an account: the question while its user did not choose yet, and the switch.
 */
#[TypeScript]
final class AccountUpdatesData extends JournalData
{
    /**
     * @param  bool  $isRequested  whether the question still waits for its user
     * @param  bool  $isOn
     * @param  string  $word  whether it is on, in words
     * @param  list<PageActionData>  $choices  no, then yes
     * @param  PageActionData  $turn  what the switch does
     */
    public function __construct(
        public readonly bool $isRequested,
        public readonly bool $isOn,
        public readonly string $word,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $choices,
        public readonly PageActionData $turn,
    ) {}

    /**
     * The choice of the user of the account, with what they can choose.
     */
    public static function ofAccount(IntegrationAccount $account): self
    {
        $isOn = $account->update_use->is(UpdateUse::Allowed);
        $no = self::choiceOf(UpdateUse::Refused, __('integrations.account_updates.no'), $account);
        $yes = self::choiceOf(UpdateUse::Allowed, __('integrations.account_updates.yes'), $account);

        return self::from([
            'isRequested' => $account->update_use->is(UpdateUse::Requested),
            'isOn' => $isOn,
            'word' => $isOn ? __('integrations.account_updates.on') : __('integrations.account_updates.off'),
            'choices' => [$no, $yes],
            'turn' => $isOn ? $no : $yes,
        ]);
    }

    /**
     * The action that sets the choice.
     */
    private static function choiceOf(UpdateUse $use, string $label, IntegrationAccount $account): PageActionData
    {
        return PageActionData::ofCommand($label, SetUpdateUseCommand::class, $account->id, ['use' => $use]);
    }
}
