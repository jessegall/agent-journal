<?php

declare(strict_types=1);

namespace Tests\Fixtures\SourceShapedValues;

final class ReadCursor
{
    public function examples(CursorInput $input, string $direct): array
    {
        $cursor = $input->cursor();
        $ternary = $cursor === '' ? null : $cursor;
        $matched = match ($cursor) {
            '' => null,
            default => $cursor,
        };
        $short = $input->cursor() ?: null;
        $coalesced = $cursor ?? '';
        $display = $input->cursor() ?? 'No cursor';
        $plain = $direct === '' ? null : $direct;

        return [$ternary, $matched, $short, $coalesced, $display, $plain];
    }
}
