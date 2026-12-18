<?php

declare(strict_types=1);

namespace Tests\Fixtures\BlankStrings;

/**
 * Blank strings in every place a method can hold one.
 */
final class Places
{
    public function fill(string $text, array $parts): string
    {
        $note = '';

        $row = ['title' => '', '' => $text];

        $isBlank = $text === '' || $text !== '' && $text == '';

        $joined = implode('', $parts).str_pad($text, 4, '');

        $line = ''.$text;

        $title = $isBlank ? '' : ($note ?? '');

        $shade = match ($text) { 'a' => '', '' => 'b', default => 'c' };

        return '';
    }

    public function show(): void
    {
        echo '';
    }
}

enum Shade: string
{
    case Plain = '';
}
