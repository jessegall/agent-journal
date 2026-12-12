<?php

declare(strict_types=1);

namespace Tests\Fixtures\BuildableValues;

/**
 * A shelf that builds books and covers.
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

    /**
     * A cover of ten values, past its builder.
     */
    public function cover(): CoverData
    {
        return CoverData::from([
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
