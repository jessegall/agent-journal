<?php

declare(strict_types=1);

namespace Tests\Fixtures\PublicMethodStories;

/**
 * Public methods that do not read as a short story, beside one that does and a private method that may do raw work.
 */
final class PropsReader
{
    /**
     * @param  list<string>  $childProperties
     * @return list<string>
     */
    public function nested(string $header, array $childProperties): array
    {
        return array_values(array_unique([...explode(',', $header), ...array_values($childProperties)]));
    }

    public function selected(bool $isChild): array
    {
        return $isChild ? $this->childProps() : $this->wholePage();
    }

    public function long(): int
    {
        $one = 1;
        $two = 2;
        $three = 3;
        $four = 4;
        $five = 5;
        $six = 6;
        $seven = 7;
        $eight = 8;

        return $one + $two + $three + $four + $five + $six + $seven + $eight;
    }

    public function nestedLong(bool $isChild): int
    {
        $one = 1;

        if ($isChild) {
            $two = 2;
            $three = 3;
            $four = 4;

            try {
                $five = 5;
                $six = 6;
            } finally {
                $one = 0;
            }
        }

        return $one;
    }

    /**
     * @param  list<string>  $now
     * @param  list<string>  $before
     * @return list<string>
     */
    public function addedProps(array $now, array $before): array
    {
        return array_values(array_diff($now, $before));
    }

    /**
     * @param  list<string>  $childProperties
     * @return list<string>
     */
    public function story(string $header, array $childProperties): array
    {
        $requested = $this->requestedIn($header);

        return $this->merged($requested, $childProperties);
    }

    /**
     * @return list<string>
     */
    private function requestedIn(string $header): array
    {
        return array_values(array_filter(explode(',', $header)));
    }

    /**
     * @param  list<string>  $requested
     * @param  list<string>  $childProperties
     * @return list<string>
     */
    private function merged(array $requested, array $childProperties): array
    {
        return array_values(array_unique([...$requested, ...$childProperties]));
    }

    /**
     * @return list<string>
     */
    private function childProps(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    private function wholePage(): array
    {
        return [];
    }

    public function fill(object $record): object
    {
        $record->first = 1;
        $record->second = 2;
        $record->third = 3;
        $record->fourth = 4;
        $record->fifth = 5;
        $record->sixth = 6;
        $record->seventh = 7;
        $record->eighth = 8;
        $record->ninth = 9;

        return $record;
    }

    public function take(object $record, object $data): object
    {
        $record->first = 1;
        $record->fillFromData($data);
        $record->second = 2;
        $record->check();
        $record->save();
        $record->reload();
        $record->raise();
        $record->close();
        $record->send();

        return $record;
    }
}
