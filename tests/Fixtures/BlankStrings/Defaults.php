<?php

declare(strict_types=1);

namespace Tests\Fixtures\BlankStrings;

/**
 * A shelf whose texts default to blank strings.
 */
final class Defaults
{
    public const string LABEL = '';

    private string $note = '';

    public function __construct(
        public readonly string $title = '',
    ) {}

    public function describe(string $prefix = ''): string
    {
        return $prefix.$this->title.$this->note;
    }
}
