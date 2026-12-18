<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;

/**
 * A dialog of the project's page about one of its records, and the action that opens it; each dialog names its own name,
 * label and how the page declares it.
 */
abstract readonly class ProjectPageDialog
{
    /**
     * The dialog of the record as the project's page declares it.
     */
    abstract public static function of(string $recordId): PageDialogData;

    /**
     * The action that opens the record's dialog.
     */
    public static function openActionOf(string $recordId): PageActionData
    {
        $label = static::label($recordId);
        $name = static::nameOf($recordId);

        return PageActionData::dialog($label, $name);
    }

    /**
     * The name of the record's dialog on the project's page.
     */
    protected static function nameOf(string $recordId): string
    {
        return static::namePrefix().$recordId;
    }

    /**
     * What the names of these dialogs start with, before the record's id.
     */
    abstract protected static function namePrefix(): string;

    /**
     * What the action that opens the record's dialog is called.
     */
    abstract protected static function label(string $recordId): string;
}
