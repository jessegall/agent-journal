<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Reads the Markdown files of a folder as pieces of instructions, each keyed by its path in the folder without .md.
 */
final readonly class InstructionReader
{
    /**
     * The folder of a domain that holds its instructions.
     */
    private const string DOMAIN_FOLDER = 'resources/instructions';

    public function __construct(private Filesystem $files) {}

    /**
     * The instructions a domain ships in its resources/instructions folder, in the domains' part.
     *
     * @param  string  $domainFolder
     * @return list<Instruction>
     */
    public function piecesOfDomain(string $domainFolder): array
    {
        return $this->piecesIn($domainFolder.'/'.self::DOMAIN_FOLDER, InstructionSection::Domain);
    }

    /**
     * The pieces of the folder, in the part given; none when the folder is not there.
     *
     * @param  string  $folder
     * @param  InstructionSection  $section
     * @return list<Instruction>
     */
    public function piecesIn(string $folder, InstructionSection $section): array
    {
        if (! $this->files->isDirectory($folder)) {
            return [];
        }

        $files = $this->files->allFiles($folder);
        $kept = array_filter($files, self::isMarkdown(...));
        $markdown = array_values($kept);

        return array_map(static fn (SplFileInfo $file): Instruction => Instruction::ofFile($file, $section), $markdown);
    }

    /**
     * Whether the file is Markdown.
     */
    private static function isMarkdown(SplFileInfo $file): bool
    {
        return $file->getExtension() === Instruction::EXTENSION;
    }
}
