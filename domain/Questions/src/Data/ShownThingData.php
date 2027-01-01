<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Questions\Enums\ShownType;

/**
 * A record a version of a question shows, as it was found when the version was made.
 */
final class ShownThingData extends JournalData
{
    /**
     * @param  string  $record  its type and id
     * @param  string  $name
     * @param  ShownType  $type
     * @param  Option<int>  $width  of a picture, so its room is there before it loads
     * @param  Option<int>  $height
     * @param  Option<int>  $revision  the version of a document or artifact that is shown
     */
    public function __construct(
        public readonly string $record,
        public readonly string $name,
        public readonly ShownType $type,
        public readonly Option $width = new None(),
        public readonly Option $height = new None(),
        public readonly Option $revision = new None(),
    ) {}

    /**
     * The key of the record at the version shown.
     */
    public function key(): string
    {
        return $this->revision->map(fn (int $number): string => "{$this->record}@{$number}")->getOrElse($this->record);
    }
}
