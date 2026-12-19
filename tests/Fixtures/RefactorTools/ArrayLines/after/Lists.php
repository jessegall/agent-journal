<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ArrayLines;

/**
 * Lists in every layout the array rule judges.
 */
final class Lists
{
    /**
     * An array with keys on one line, its values lists.
     */
    public function listeners(): array
    {
        return [
            'created' => ['notify'],
            'deleted' => ['clean', 'log'],
        ];
    }

    /**
     * A list of values split over lines that one line holds.
     */
    public function colours(): array
    {
        $colours = ['red', 'green', 'blue'];

        return $colours;
    }

    /**
     * Two lists of one call, each split over lines that one line holds.
     */
    public function joined(): array
    {
        return array_combine(['a', 'b'], ['c']);
    }

    /**
     * A list too long for its line.
     */
    public function words(): array
    {
        return [
            'the first of the words',
            'the second of the words',
            'the third of the words',
            'the fourth of the words',
        ];
    }

    /**
     * A list in a loop, and an array with one key.
     */
    public function looped(): array
    {
        foreach (['one', 'two'] as $number) {
            $numbers[] = ['number' => $number];
        }

        return $numbers;
    }

    /**
     * A list of arrays with keys.
     */
    public function entries(): array
    {
        return [
            [
                'name' => 'one',
                'size' => 1,
            ],
            [
                'name' => 'two',
                'size' => 2,
            ],
        ];
    }
}
