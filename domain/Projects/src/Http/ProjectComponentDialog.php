<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Data\PageDialogData;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Override;

/**
 * A dialog of the project's page drawn by a component of its own, opened with the record's id as one named value.
 */
abstract readonly class ProjectComponentDialog extends ProjectPageDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function of(string $recordId): PageDialogData
    {
        $dialog = static::referenceOf($recordId);
        $values = [static::valueName() => $recordId];

        return PageDialogData::onPage(ProjectShowPage::class, static::component(), $dialog, $values);
    }

    /**
     * The component that draws the dialog, from the domain's resources/js folder without .vue.
     */
    abstract protected static function component(): string;

    /**
     * The name of the value that holds the record's id when the dialog opens.
     */
    abstract protected static function valueName(): string;
}
