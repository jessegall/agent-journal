<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Instructions\Enums\InstructionSection;
use PhpOption\None;
use PhpOption\Option;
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

    /**
     * @param  string  $key
     * @param  InstructionSection  $section
     * @param  string  $text
     * @param  Option<string>  $authorId  who wrote the text last; none for a text the journal or the project brings
     */
    public function __construct(
        public readonly string $key,
        public readonly InstructionSection $section,
        public readonly string $text,
        public readonly Option $authorId,
    ) {}

    /**
     * A piece in the user part, which a user or an agent wrote.
     *
     * @param  string  $key
     * @param  string  $text
     * @param  Option<string>  $authorId
     * @return self
     */
    public static function ofUser(string $key, string $text, Option $authorId): self
    {
        return new self($key, InstructionSection::User, $text, $authorId);
    }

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

        return new self($key, $section, $text, None::create());
    }
}
