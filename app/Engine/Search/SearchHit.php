<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;

/**
 * A record that holds the words searched for: the record, its title, a line about it when it has one and the address
 * of its page.
 */
final readonly class SearchHit
{
    /**
     * @param  RecordReference  $record
     * @param  string  $title
     * @param  Option<string>  $line
     * @param  string  $address
     */
    public function __construct(
        public RecordReference $record,
        public string $title,
        public string $address,
        public Option $line = new None(),
    ) {}

    /**
     * The hit for a record, at its page's route, with no line under its title.
     */
    public static function of(RootModel $record, string $route, string $title): self
    {
        $reference = RecordReference::of($record);
        $address = route($route, $record->getKey());

        return new self($reference, $title, $address);
    }

    /**
     * The same hit with a line under its title.
     */
    public function withLine(string $line): self
    {
        return clone ($this, ['line' => new Some($line)]);
    }

    /**
     * The hit opening another address than its record's plain one, such as with a filter beside it.
     */
    public function withAddress(string $address): self
    {
        return clone ($this, ['address' => $address]);
    }
}
