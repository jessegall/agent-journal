<?php

declare(strict_types=1);

namespace Tests\Fixtures\TrailingNulls;

final class Note
{
    public function __construct(public string|null $title, public int|string|null $body) {}

    public static function open(string|null $title = null, string|null $body = null): void {}

    public function write(string|null $title = null, string|null $body = 'Body'): void {}

    public function copy(string|null $title, int $number): void {}

    /** @param list<string> $fields */
    public function save(Note $note, array $fields): void
    {
        self::open('Title', null);
        self::open(body: null);
        self::open(null, null);
        $note->write(null, 'Body');
        $note->write('Title', null);
        $note->write(title: null);
        self::open(...$fields, body: null);
    }
}
