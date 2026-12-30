<?php

declare(strict_types=1);

namespace App\Http\Layouts\Concerns;

use App\Engine\Domains\RootModel;
use App\Http\Data\ReaderActionsData;
use App\Http\Data\ReaderAdditionData;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\ReaderTitleExtensionData;
use App\Http\Enums\ReaderPart;
use App\Http\Support\RecordPartReader;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Sends what stands around a record on its page, each part as a value of its own that is read again only for what
 * changes it. The menu of the record is none of them: it is read once it opens.
 */
trait SendsRecordParts
{
    #[Hidden, FromContainer(RecordPartReader::class)]
    public RecordPartReader $recordParts;

    /**
     * The settings of the record, each with its choices.
     *
     * @var LiveProp|list<ReaderSettingData>
     */
    #[Computed]
    public LiveProp|array $recordSettings {
        get => $this->recordParts->settingsOf($this->partedRecord(...));
    }

    /**
     * The leading actions of the record, with the forms they open.
     */
    #[Computed]
    public LiveProp|ReaderActionsData $recordActions {
        get => $this->recordParts->actionsOf($this->partedRecord(...));
    }

    /**
     * Whose the record is and with whom it is shared.
     */
    #[Computed]
    public LiveProp|ReaderAdditionData $recordOwners {
        get => $this->recordParts->additionOf(ReaderPart::Owners, $this->partedRecord(...));
    }

    /**
     * What the domains add among the fields and the sections of the record, such as who has a task.
     */
    #[Computed]
    public LiveProp|ReaderAdditionData $recordAdditions {
        get => $this->recordParts->additionOf(ReaderPart::Additions, $this->partedRecord(...));
    }

    /**
     * What the domains add to the line under the title, such as tags.
     *
     * @var LiveProp|list<ReaderTitleExtensionData>
     */
    #[Computed]
    public LiveProp|array $recordMarks {
        get => $this->recordParts->marksOf($this->partedRecord(...));
    }

    /**
     * The comments on the record.
     */
    #[Computed]
    public LiveProp|ReaderAdditionData $recordComments {
        get => $this->recordParts->additionOf(ReaderPart::Comments, $this->partedRecord(...));
    }

    /**
     * The record the parts stand around.
     */
    protected function partedRecord(): RootModel
    {
        return $this->request->record();
    }
}
