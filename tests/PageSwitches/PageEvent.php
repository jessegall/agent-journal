<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * An event a page listens for, by its group and the record it happens in, with the records of the address of the page.
 */
final readonly class PageEvent
{
    /**
     * @param  string  $name  as the page names it, such as TaskEvent@task:01...
     * @param  string  $address  of the page, with its open parts
     * @param  array<string, string>  $recordIds  the id of each record in the address, by the address up to it
     */
    public function __construct(public string $name, private string $address, private array $recordIds) {}

    /**
     * The name of its group.
     */
    public function group(): string
    {
        return Str::before($this->name, '@');
    }

    /**
     * The type of the records the page lists, by the last part of its address.
     */
    public function listedType(): string
    {
        return Str::singular(basename($this->address));
    }

    /**
     * The record it happens in as text; the chat of the page for one that happens anywhere.
     */
    public function record(): string
    {
        $chat = $this->pageRecordOf('inbox')->map(static fn (string $id): string => "inbox:{$id}");

        if (str_contains($this->name, '@')) {
            return Str::after($this->name, '@');
        }

        return $chat->getOrElse('');
    }

    /**
     * The actor it happens to; none when it happens in another record or anywhere.
     *
     * @return Option<string>
     */
    public function actorId(): Option
    {
        return $this->recordIn('actor');
    }

    /**
     * The record of the type it happens in, or else the one the page is about; none for a page about no such record.
     *
     * @param  string  $type
     * @return Option<string>
     */
    public function idOf(string $type): Option
    {
        return $this->recordIn($type)->orElse($this->pageRecordOf($type));
    }

    /**
     * The record of the page that stands last in its address, as text; none for a page about no record.
     *
     * @return Option<string>
     */
    public function pageRecord(): Option
    {
        $address = array_key_last($this->recordIds);

        if ($address === null) {
            return new None();
        }

        return new Some(self::typeAt($address).':'.$this->recordIds[$address]);
    }

    /**
     * The record of the type in its name.
     *
     * @param  string  $type
     * @return Option<string>
     */
    private function recordIn(string $type): Option
    {
        $record = Str::after($this->name, '@');

        return Option::when(str_starts_with($record, "{$type}:"), Str::after($record, ':'));
    }

    /**
     * The record of the type in the address of the page.
     *
     * @param  string  $type
     * @return Option<string>
     */
    private function pageRecordOf(string $type): Option
    {
        foreach ($this->recordIds as $address => $id) {
            if (self::typeAt($address) === $type) {
                return new Some($id);
            }
        }

        return new None();
    }

    /**
     * The type of the record at the end of the address: that of its list for one the address only calls a record.
     */
    private static function typeAt(string $address): string
    {
        $type = trim((string) strrchr($address, '{'), '{}');

        return match (true) {
            $type === 'page' && str_starts_with($address, 'books/') => 'book_page',
            $type === 'entry' && str_starts_with($address, 'toolkits/') => 'toolkit',
            $type === 'record' => Str::singular(basename(dirname($address))),
            default => $type,
        };
    }
}
