<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ArrayLines;

/**
 * Lists in every layout the array rule judges.
 */
final class Lists
{
    /**
     * A returned array with a nested one on one line.
     */
    public function listeners(): array
    {
        return [
            'created' => [
                'notify',
            ],
            'deleted' => [
                'clean',
                'log',
            ],
        ];
    }

    /**
     * An assigned array that crams two entries on a line.
     */
    public function colours(): array
    {
        $colours = [
            'red',
            'green',
            'blue',
        ];

        return $colours;
    }

    /**
     * An argument split over lines that one line holds.
     */
    public function joined(): string
    {
        return implode(', ', ['a', 'b']);
    }

    /**
     * A returned array laid out already.
     */
    public function laidOut(): array
    {
        return [
            'one',
        ];
    }
}
