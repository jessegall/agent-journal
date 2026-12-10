<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Text;

use App\Support\Data\TextSelection;
use App\Support\MarkdownText;
use App\Support\Text\Exceptions\SectionMissing;

/**
 * A bounded read of a text: the selected part, the lines it spans and, when it was cut, the selection that reads on
 * from where it stopped, at the same version.
 *
 * @deprecated
 */
final class TextReading
{
    /**
     * @return array{text: string, lines: string, continuation?: string}
     *
     * @throws SectionMissing
     */
    public static function read(MarkdownText $text, TextSelection $selection, int $version): array
    {
        $piece = $text->excerpt($selection);

        $read = [
            'text' => $piece->text,
            'lines' => "{$piece->firstLine}-{$piece->lastLine}",
        ];

        if ($piece->nextLine === null) {
            return $read;
        }

        $end = (string) $selection->lastLine;

        return [
            ...$read,
            'continuation' => "--lines {$piece->nextLine}-{$end} --at-revision {$version}".($selection->bullets
                ? ' --bullets'
                : '').($selection->words !== null
                ? " --grep \"{$selection->words}\"" : ''),
        ];
    }
}
