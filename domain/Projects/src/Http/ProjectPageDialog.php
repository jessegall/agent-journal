<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;
use Domain\Projects\Http\Pages\ProjectShowPage;

/**
 * A dialog of the project's page about one of its records, and the action that opens it; each dialog names its own name,
 * component, value and label.
 */
abstract readonly class ProjectPageDialog
{
    /**
     * The name.
     */
    protected const string NAME = '';

    /**
     * The component.
     */
    protected const string COMPONENT = '';

    /**
     * The value.
     */
    protected const string VALUE = '';

    /**
     * The dialog of the record as the project's page declares it.
     */
    public static function of(string $recordId): PageDialogData
    {
        return PageDialogData::onPage(ProjectShowPage::class, static::COMPONENT, static::NAME.$recordId, [
            static::VALUE => $recordId,
        ]);
    }

    /**
     * The action that opens the record's dialog.
     */
    public static function openActionOf(string $recordId): PageActionData
    {
        $label = static::label($recordId);

        return PageActionData::dialog($label, static::NAME.$recordId);
    }

    /**
     * What the action that opens the record's dialog is called.
     */
    abstract protected static function label(string $recordId): string;
}
