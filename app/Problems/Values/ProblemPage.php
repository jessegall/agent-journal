<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Support\ActorReference;
use JsonException;

/**
 * Where a page of one console list starts, as an opaque cursor bound to its list, its filter and its viewer: a
 * cursor made for another list, filter or viewer starts at the first page.
 */
final readonly class ProblemPage
{
    /**
     * The rows of one page.
     */
    public const int SIZE = 25;

    /**
     * The longest cursor a request may carry.
     */
    public const int CURSOR_MAXIMUM = 200;

    private function __construct(public string $list, public int $offset) {}

    public static function first(string $list): self
    {
        return new self($list, 0);
    }

    /**
     * The page the cursor names, when it was made for this list and viewer.
     */
    public static function fromCursor(string $list, string $cursor, ActorReference $viewer): self
    {
        if ($cursor === '' || strlen($cursor) > self::CURSOR_MAXIMUM) {
            return self::first($list);
        }

        try {
            $json = (string) base64_decode(strtr($cursor, '-_', '+/'), true);
            $fields = json_decode($json, true, 3, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return self::first($list);
        }

        $isBound = is_array($fields) && ($fields['l'] ?? null) === $list && ($fields['v'] ?? null) === $viewer->text();
        $offset = is_array($fields) ? ($fields['o'] ?? null) : null;

        if ($isBound && is_int($offset) && $offset >= 0) {
            return new self($list, $offset);
        }

        return self::first($list);
    }

    public function next(ActorReference $viewer): string
    {
        return $this->cursor($this->offset + self::SIZE, $viewer);
    }

    /**
     * The page before; none on the first.
     */
    public function previous(ActorReference $viewer): string|null
    {
        if ($this->offset === 0) {
            return null;
        }

        return $this->cursor(max(0, $this->offset - self::SIZE), $viewer);
    }

    private function cursor(int $offset, ActorReference $viewer): string
    {
        $json = json_encode(['l' => $this->list, 'v' => $viewer->text(), 'o' => $offset], JSON_THROW_ON_ERROR);

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }
}
