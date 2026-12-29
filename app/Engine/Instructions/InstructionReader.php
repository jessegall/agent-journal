<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the Markdown files of a folder as pieces of instructions, each keyed by its path in the folder without .md.
 */
#[Scoped]
final readonly class InstructionReader
{
    /**
     * The folder of a domain that holds its instructions.
     */
    private const string DOMAIN_FOLDER = 'resources/instructions';

    public function __construct(private Filesystem $files) {}

    /**
     * The journal's own pieces, then those every domain ships, in the order the domains are given.
     *
     * @param  list<Domain>  $domains
     * @return list<Instruction>
     */
    public function shippedPieces(array $domains): array
    {
        $journalPieces = $this->piecesIn(resource_path('instructions'), InstructionSection::Journal);
        $domainPieces = array_map($this->piecesOfDomain(...), $domains);

        return array_merge($journalPieces, ...$domainPieces);
    }

    /**
     * The instructions the domain ships in its resources/instructions folder, in the domains' part.
     *
     * @param  Domain  $domain
     * @return list<Instruction>
     */
    public function piecesOfDomain(Domain $domain): array
    {
        $folder = DomainFolder::pathOf($domain).'/'.self::DOMAIN_FOLDER;

        return $this->piecesIn($folder, InstructionSection::Domain);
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

        return array_map(Instruction::ofFile(?, $section), $markdown);
    }

    /**
     * Whether the file is Markdown.
     */
    private static function isMarkdown(SplFileInfo $file): bool
    {
        return $file->getExtension() === Instruction::EXTENSION;
    }
}
