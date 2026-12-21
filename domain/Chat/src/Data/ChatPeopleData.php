<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderSettingData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The other users of the journal, each with what they may do in a chat.
 */
#[TypeScript]
final class ChatPeopleData extends JournalData
{
    /**
     * The title of the dialog.
     */
    #[Computed]
    public string $title {
        get => __('chat.people.title');
    }

    /**
     * What an invitation does, or that there is nobody to invite.
     */
    #[Computed]
    public string $line {
        get => $this->people === [] ? __('chat.people.nobody') : __('chat.people.line');
    }

    /**
     * The label of the button that closes the dialog.
     */
    #[Computed]
    public string $closeLabel {
        get => __('chat.people.close_label');
    }

    /**
     * @param  list<ReaderSettingData>  $people  each user with the choice of what they may do
     */
    public function __construct(
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $people,
    ) {}
}
