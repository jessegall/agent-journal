<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderSettingData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who may use an account: everyone or not, and each other user with whether they may.
 */
#[TypeScript]
final class AccountPeopleData extends JournalData
{
    /**
     * The title of the dialog.
     */
    #[Computed]
    public string $title {
        get => __('agents.account.people.title');
    }

    /**
     * What the choice means, or that there is nobody else yet.
     */
    #[Computed]
    public string $line {
        get => match (true) {
            $this->people === [] => __('agents.account.people.nobody'),
            $this->isForEveryone => __('agents.account.people.line_everyone'),
            default => __('agents.account.people.line_chosen'),
        };
    }

    /**
     * The label of the button that closes the dialog.
     */
    #[Computed]
    public string $closeLabel {
        get => __('agents.account.people.close_label');
    }

    /**
     * @param  ReaderSettingData  $everyone
     * @param  bool  $isForEveryone
     * @param  list<ReaderSettingData>  $people  each user with the choice of what they may do
     */
    public function __construct(
        public readonly ReaderSettingData $everyone,
        public readonly bool $isForEveryone,
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $people,
    ) {}
}
