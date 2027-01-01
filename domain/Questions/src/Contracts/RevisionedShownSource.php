<?php

declare(strict_types=1);

namespace Domain\Questions\Contracts;

/**
 * Lets records that keep versions be shown at the version that was looked at.
 */
interface RevisionedShownSource extends ShownRecordSource
{
    /**
     * The page of one version of the record.
     */
    public function revisionAddress(string $id, int $revision): string;
}
