<?php

declare(strict_types=1);

namespace Tools\PageReloads;

use App\Engine\Records\RecordReference;
use Illuminate\Support\Str;

/**
 * An event that reloads a piece of a page, as the page names it to the browser.
 */
final readonly class ReloadEvent
{
    private const string RECORD_SEPARATOR = '@';

    public function __construct(private string $name) {}

    /**
     * The group of the event, without where it counts.
     */
    public function group(): string
    {
        return ltrim(Str::before($this->name, self::RECORD_SEPARATOR), '.');
    }

    /**
     * The group of the event with where it counts: in one record, by its type, or everywhere.
     */
    public function line(): string
    {
        $group = $this->group();

        if (! str_contains($this->name, self::RECORD_SEPARATOR)) {
            return "{$group}  everywhere";
        }

        $record = RecordReference::fromText(Str::after($this->name, self::RECORD_SEPARATOR));

        return "{$group}  in one {$record->type}";
    }
}
