<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStyles;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $title
 */
final class Recording extends Model
{
    public const string DEFAULT_TITLE = 'Recording';

    public static function createFor(string $source, string $title = self::DEFAULT_TITLE): self
    {
        $record = new self();
        $record->setAttribute('source', $source)->setAttribute('title', $title);
        $record->save();

        return $record;
    }
}
