<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderSettingData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings of an account for its owner: its name, who may use it, and what else can be done with it.
 */
#[TypeScript]
final class AccountSettingsData extends JournalData
{
    /**
     * What the choice of who may use it means, that there is nobody else yet, or that the login is on the machine of its
     * owner.
     */
    #[Computed]
    public string $line {
        get => match (true) {
            $this->everyone->isEmpty() => __('agents.account.users.line_local'),
            $this->users === [] => __('agents.account.users.nobody'),
            $this->isForEveryone => __('agents.account.users.line_everyone'),
            default => __('agents.account.users.line_chosen'),
        };
    }

    /**
     * The label of the button that closes the dialog.
     */
    #[Computed]
    public string $closeLabel {
        get => __('agents.account.users.close_label');
    }

    /**
     * @param  string  $title  the name of the account
     * @param  string  $renameUrl
     * @param  Option<ReaderSettingData>  $everyone  none for the login on its owner's own machine
     * @param  bool  $isForEveryone
     * @param  list<ReaderSettingData>  $users  each user with the choice of what they may do
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $title,
        public readonly string $renameUrl,
        public readonly Option $everyone,
        public readonly bool $isForEveryone,
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $users,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
    ) {}
}
