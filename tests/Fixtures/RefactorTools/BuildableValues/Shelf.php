<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BuildableValues;

/**
 * A shelf that builds a book with ten values.
 */
final class Shelf
{
    /**
     * A book of ten values.
     */
    public function book(): BookData
    {
        return BookData::from([
            'title' => 'title',
            'author' => 'author',
            'shelf' => 'shelf',
            'room' => 'room',
            'floor' => 'floor',
            'colour' => 'colour',
            'pages' => 'pages',
            'year' => 'year',
            'language' => 'language',
            'publisher' => 'publisher',
        ]);
    }
}
