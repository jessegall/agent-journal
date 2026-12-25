<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Texts\TextSection;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads the guide for those who build extensions from docs/extension-development: its README opens it, and each heading
 * there that links to files beside it is a chapter with those files as pages.
 */
final readonly class HelpGuideReader
{
    /**
     * The folder of the guide, from the root of the journal.
     */
    public const string FOLDER = 'docs/extension-development';

    /**
     * The file that opens the guide.
     */
    public const string OPENING_FILE = 'README.md';

    /**
     * A link to a file beside the README.
     */
    private const string LINK = '/\]\(([a-z0-9-]+)\.md\)/';

    public function __construct(private Filesystem $files) {}

    /**
     * The guide as its files write it.
     */
    public function guide(): HelpGuide
    {
        $opening = HelpPage::of(HelpGuide::KEY, HelpGuide::OPENING, $this->textOf(self::OPENING_FILE));
        $chapters = [];

        foreach ($opening->sections() as $section) {
            $pages = $this->pagesOf($section);

            foreach ($section->heading as $title) {
                if ($pages !== []) {
                    $chapters[] = new HelpChapter($title, $pages);
                }
            }
        }

        return new HelpGuide($opening, $chapters);
    }

    /**
     * The pages the section links to, in the order it names them.
     *
     * @param  TextSection  $section
     * @return list<HelpPage>
     */
    private function pagesOf(TextSection $section): array
    {
        preg_match_all(self::LINK, $section->text, $found);

        $pages = [];

        foreach (array_unique($found[1]) as $name) {
            $file = $name.HelpReader::EXTENSION;

            $pages[] = HelpPage::of(HelpGuide::KEY, $name, $this->textOf($file));
        }

        return $pages;
    }

    /**
     * The text of a file of the guide.
     */
    private function textOf(string $file): string
    {
        $path = base_path(self::FOLDER."/{$file}");

        return $this->files->get($path);
    }
}
