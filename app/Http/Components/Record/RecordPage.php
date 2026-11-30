<?php

declare(strict_types=1);

namespace App\Http\Components\Record;

use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Page\RecipePage;
use App\Navigation\Contracts\RecordWindow;
use App\Support\RecordIdentity;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Hidden;

abstract class RecordPage extends RecipePage implements RecordWindow
{
    public function __construct(
        string $key,
        string $title,
        LayoutPartData $root,
        #[Hidden]
        public readonly RecordIdentity $record,
    ) {
        parent::__construct($key, $title, $root);
    }

    /** The page that shows this record. */
    final public static function showingRecord(RecordLayoutData $record): static
    {
        return static::from([
            'key' => $record->shown->root->key,
            'title' => static::TITLE,
            'root' => $record->shown->root,
            'record' => $record->record,
        ]);
    }

    public function shownRecord(): Option
    {
        return new Some($this->record);
    }
}
