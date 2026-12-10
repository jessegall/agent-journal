<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Actors\ActorReference;
use Domain\Problems\Data\ProblemCursorData;
use JsonException;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

/**
 * Where a page of one console list starts, as an opaque cursor bound to its list, its filter and its viewer: a
 * cursor made for another list, filter or viewer starts at the first page.
 *
 * @deprecated
 */
final class ProblemPage extends Dto
{
    /**
     * The rows of one page.
     */
    public const int SIZE = 25;

    /**
     * The longest cursor a request may carry.
     */
    public const int CURSOR_MAXIMUM = 200;

    private function __construct(public readonly string $list, public readonly int $offset) {}

    public static function first(string $list): self
    {
        return new self($list, 0);
    }

    /**
     * The page the cursor names, when it was made for this list and viewer.
     */
    public static function fromCursor(string $list, string $cursor, ActorReference $viewer): self
    {
        if (! self::hasValidCursorLength($cursor)) {
            return self::first($list);
        }

        try {
            $base64 = strtr($cursor, '-_', '+/');
            $json = (string) base64_decode($base64, true);
            $fields = ProblemCursorData::from(json_decode($json, true, 3, JSON_THROW_ON_ERROR));
        } catch (JsonException|CannotCreateData|TypeError $invalidCursor) {
            return self::first($list);
        }

        return self::matchingPage($list, $fields, $viewer);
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
        if ($this->isFirstPage()) {
            return null;
        }

        return $this->cursor(max(0, $this->offset - self::SIZE), $viewer);
    }

    private function cursor(int $offset, ActorReference $viewer): string
    {
        $json = ProblemCursorData::from(['l' => $this->list, 'v' => $viewer->text(), 'o' => $offset])->toJson();

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    private static function matchingPage(string $list, ProblemCursorData $fields, ActorReference $viewer): self
    {
        if (self::matchesCursor($fields, $list, $viewer)) {
            return new self($list, $fields->offset);
        }

        return self::first($list);
    }

    private static function hasValidCursorLength(string $cursor): bool
    {
        return $cursor !== '' && strlen($cursor) > self::CURSOR_MAXIMUM === false;
    }

    private function isFirstPage(): bool
    {
        return $this->offset === 0;
    }

    private static function matchesCursor(
        ProblemCursorData $fields,
        string $list,
        ActorReference $viewer,
    ): bool {
        return $fields->list === $list && $fields->viewer === $viewer->text() && $fields->offset >= 0;
    }
}
