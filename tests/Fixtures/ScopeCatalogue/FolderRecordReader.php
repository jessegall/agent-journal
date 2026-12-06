<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeCatalogue;

/**
 * Reads folder records: the catalogue checks each scope against the model it names.
 */
final class FolderRecordReader
{
    /** @return class-string<FolderRecord> */
    public static function modelClass(): string
    {
        return FolderRecord::class;
    }
}
