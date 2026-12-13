<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Instructions\Enums\InstructionSection;
use Symfony\Component\Finder\SplFileInfo;

/**
 * One piece of instructions: its key, the part it stands in, and its text.
 */
final class Instruction extends JournalDto
{
    /**
     * The extension of a file that holds a piece.
     */
    public const string EXTENSION = 'md';

    public function __construct(
        public readonly string $key,
        public readonly InstructionSection $section,
        public readonly string $text,
    ) {}

    /**
     * The same piece with another text, such as with its placeholders filled.
     */
    public function withText(string $text): self
    {
        return clone ($this, ['text' => $text]);
    }

    /**
     * The piece a Markdown file holds, keyed by its path in its folder without the extension.
     */
    public static function ofFile(SplFileInfo $file, InstructionSection $section): self
    {
        $path = $file->getRelativePathname();
        $key = substr($path, 0, -strlen('.'.self::EXTENSION));
        $text = trim($file->getContents());

        return new self($key, $section, $text);
    }
}
