<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads the Markdown files of a folder as the help pages of a subject, with the values of the code filled in.
 */
final readonly class HelpReader
{
    /**
     * The end of the name of a help file.
     */
    public const string EXTENSION = '.md';

    public function __construct(
        private Filesystem $files,
        private InstructionComposer $composer,
        private CurrentActor $current,
    ) {}

    /**
     * The subject of the folder with its pages in order; none for a folder that is not there or holds no page.
     *
     * @param  HelpFolder  $folder
     * @return Option<HelpSubject>
     */
    public function subjectIn(HelpFolder $folder): Option
    {
        $title = $folder->title;
        $icon = $folder->icon;
        $pages = [];

        foreach ($this->files->glob("{$folder->path}/*".self::EXTENSION) as $path) {
            $frontMatter = HelpFrontMatter::of($this->files->get($path));
            $named = $frontMatter->valueOf(HelpFrontMatter::ICON);

            $title = $frontMatter->valueOf(HelpFrontMatter::SUBJECT)->getOrElse($title);
            $icon = $named->flatMap(self::iconNamed(...))->orElse($icon);

            $pages[] = $this->pageOf($folder, basename($path, self::EXTENSION), $frontMatter);
        }

        if ($pages === []) {
            return new None();
        }

        usort($pages, self::inOrder(...));

        return new Some(new HelpSubject($folder->key, $title, $icon->getOrElse(Icon::Book), $pages, $folder->heading));
    }

    /**
     * The page of a file in the folder.
     */
    private function pageOf(HelpFolder $folder, string $name, HelpFrontMatter $frontMatter): HelpPage
    {
        $position = $frontMatter->valueOf(HelpFrontMatter::POSITION)
            ->filter(ctype_digit(...))
            ->map(intval(...))
            ->getOrElse(HelpPage::LAST_POSITION);

        $text = $this->composer->filled($frontMatter->body, $this->current->acting());

        return HelpPage::of($folder->key, $name, $text, $position);
    }

    /**
     * The icon with the name; none for a name the journal has no icon for.
     *
     * @param  string  $name
     * @return Option<Icon>
     */
    private static function iconNamed(string $name): Option
    {
        return Option::fromValue(Icon::tryFrom($name));
    }

    /**
     * Orders two pages by their position, and those with the same position by their name.
     */
    private static function inOrder(HelpPage $first, HelpPage $second): int
    {
        return [$first->position, $first->name] <=> [$second->position, $second->name];
    }
}
