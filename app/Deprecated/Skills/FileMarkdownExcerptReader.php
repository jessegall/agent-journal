<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Skills\Data\SkillSection;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Exceptions\ContentMissing;
use App\Deprecated\Skills\Exceptions\ContentTooLarge;
use App\Deprecated\Skills\Exceptions\FolderMissing;
use App\Deprecated\Skills\Exceptions\MarkdownInvalid;
use App\Deprecated\Skills\Exceptions\SkillSourceInvalid;
use App\Deprecated\Skills\Navigation\Exceptions\FileOutsideRootFolder;
use App\Deprecated\Skills\Navigation\Exceptions\FilePathInvalid;
use App\Deprecated\Skills\Navigation\Exceptions\FolderClosed;
use App\Deprecated\Skills\Navigation\Exceptions\LinkLeavesRootFolder;
use App\Deprecated\Skills\Navigation\Exceptions\LinkLoop;
use App\Deprecated\Skills\Support\Reads\Contracts\MarkdownExcerptReader;
use App\Deprecated\Skills\Support\Reads\Data\MarkdownExcerpt;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Exceptions\FileMissing;
use App\Deprecated\Support\Files\Exceptions\FileUnreadable;
use App\Deprecated\Support\MarkdownText;
use App\Deprecated\Support\Text\Data\Section;
use Illuminate\Support\Str;
use App\Deprecated\Skills\FrontMatter;

/**
 * Reads Markdown parts and assets from an owner's resources/skills folder, and nowhere else: no absolute path, no
 * parent step, no URL and no symlink that leaves the folder. A part is taken as written; it includes nothing itself.
 *
 * @deprecated
 */
final readonly class FileMarkdownExcerptReader implements MarkdownExcerptReader
{
    public function __construct(private FileService $files) {}

    /**
     * The part's Markdown: the whole body without its front matter, or the subtree under its heading path without
     * that heading.
     *
     * @throws SkillSourceInvalid
     */
    public function read(MarkdownExcerpt $piece, SkillOwner $owner): string
    {
        $markdown = $this->markdownOf($piece->file, $owner);

        if ($piece->isWholeBody()) {
            return trim($markdown->text, "\n");
        }

        $sections = $markdown->sectionsAtPath($piece->headingPath);

        return match (count($sections)) {
            0 => throw SkillSourceInvalid::missingHeading($piece->selector()),
            1 => trim($this->bodyUnderHeading($markdown, $sections[0]->firstLine, $sections[0]->lastLine), "\n"),
            default => throw SkillSourceInvalid::repeatedHeading($piece->selector()),
        };
    }

    /**
     * The sections of a skill file: the text under its # title as the purpose, then one section per ## heading, keyed
     * by the heading in kebab case. The # title must be the skill's name.
     *
     * @return list<SkillSection>
     *
     * @throws SkillSourceInvalid
     */
    public function sectionsOf(string $file, SkillOwner $owner, string $name): array
    {
        $markdown = $this->markdownOf($file, $owner);
        $title = $this->titleOf($markdown, $file, $name);
        $sectionsByHeading = array_filter($markdown->sections, fn (Section $section) => $section->level === 2);
        $headings = array_values($sectionsByHeading);
        $purpose = $this->purposeOf($markdown, $title, $headings[0] ?? null);
        $sections = $this->sections($purpose);

        return $this->withHeadingSections($sections, $headings, $file, $name);
    }

    /**
     * The file's one # title, which stands first in the file and is the skill's name.
     *
     * @throws SkillSourceInvalid
     */
    private function titleOf(MarkdownText $markdown, string $file, string $name): Section
    {
        $outline = array_values(array_filter($markdown->sections, fn (Section $section) => $section->level > 0));
        $title = $outline[0] ?? null;

        $textBeforeTitle = array_filter(
            $markdown->sections,
            fn (Section $section) => $section->level === 0 && trim(
                $markdown->lines($section->firstLine, $section->lastLine),
            ) !== '',
        );

        if ($this->hasNoLeadingTitle($title, $textBeforeTitle)) {
            throw SkillSourceInvalid::missingTitle($file);
        }

        $secondTitle = array_find(array_slice($outline, 1), fn (Section $heading) => $heading->level === 1);

        if ($secondTitle !== null) {
            throw SkillSourceInvalid::secondTitle($file, $secondTitle->heading);
        }

        if ($this->matchesHeading($title, $name)) {
            return $title;
        }

        throw SkillSourceInvalid::titleDiffers(
            $file,
            $title->heading,
            $name,
        );
    }

    /**
     * @throws SkillSourceInvalid
     */
    private function markdownOf(string $file, SkillOwner $owner): MarkdownText
    {
        $text = $this->sourceOf($file, $owner);

        try {
            return MarkdownText::body(FrontMatter::without(str_replace(["\r\n", "\r"], "\n", $text)));
        } catch (MarkdownInvalid|ContentMissing|ContentTooLarge $refusal) {
            throw SkillSourceInvalid::unreadable($file, $refusal);
        }
    }

    /**
     * The text of a skill source inside its owner's resources/skills folder, read through the funnel, which refuses a
     * path that escapes its root and a link that leaves the root folder; each refusal is told as the skill's own.
     *
     * @throws SkillSourceInvalid
     */
    private function sourceOf(string $file, SkillOwner $owner): string
    {
        try {
            return $this->files->read($this->files->filePathOf($owner->skillsFolder())->child($file));
        } catch (FilePathInvalid|FileOutsideRootFolder|FolderClosed|LinkLeavesRootFolder $refusal) {
            throw SkillSourceInvalid::outsideFolder($file, $refusal);
        } catch (FileMissing|FolderMissing|LinkLoop $refusal) {
            throw SkillSourceInvalid::missingFile($file, $refusal);
        } catch (FileUnreadable $refusal) {
            throw SkillSourceInvalid::unreadable($file, $refusal);
        }
    }

    /**
     * The lines of a section below its heading line, and below a setext underline when the heading has one.
     */
    private function bodyUnderHeading(MarkdownText $markdown, int $firstLine, int $lastLine): string
    {
        $next = $firstLine + 1;
        $underlined = $next <= $lastLine && preg_match('/^ {0,3}(=+|-+)\s*$/', $markdown->lines($next, $next)) === 1;
        $start = $underlined ? $next + 1 : $next;

        if ($this->startsAfterLastLine($start, $lastLine)) {
            return '';
        }

        return $markdown->lines($start, $lastLine);
    }

    /**
     * @return array{}|array{SkillSection}
     */
    private function sections(string $purpose): array
    {
        if (! $this->hasPurpose($purpose)) {
            return [];
        }

        return [SkillSection::text('purpose', 'Purpose', $purpose)];
    }

    private function purposeOf(MarkdownText $markdown, Section $title, Section|null $firstHeading = null): string
    {
        $end = $firstHeading === null ? $title->lastLine : $firstHeading->firstLine - 1;
        $body = $this->bodyUnderHeading($markdown, $title->firstLine, $end);

        return trim($body, "\n");
    }

    /**
     * @param  list<SkillSection>  $sections
     * @param  list<Section>  $headings
     * @return list<SkillSection>
     */
    private function withHeadingSections(array $sections, array $headings, string $file, string $name): array
    {
        foreach ($headings as $heading) {
            $key = Str::slug($heading->heading);

            if ($this->hasNoSectionKey($key)) {
                throw SkillSourceInvalid::headingWithoutKey($file, $heading->heading);
            }

            $piece = MarkdownExcerpt::heading($file, [$name, $heading->heading]);

            $sections[] = SkillSection::markdown(
                $key,
                $heading->heading,
                $piece,
            );
        }

        return $sections;
    }

    /** @phpstan-assert-if-true !'' $purpose */
    private function hasPurpose(string $purpose): bool
    {
        return $purpose !== '';
    }

    private function matchesHeading(Section $title, string $name): bool
    {
        return $title->heading === $name;
    }

    private function startsAfterLastLine(int $start, int $line): bool
    {
        return $start > $line;
    }

    /**
     * @param  array<array-key, mixed>  $textBeforeTitle
     *
     * @phpstan-assert-if-false !=null $title
     * @phpstan-assert-if-false =array{} $textBeforeTitle
     */
    private function hasNoLeadingTitle(Section|null $title, array $textBeforeTitle): bool
    {
        return $title === null || $title->level !== 1 || $textBeforeTitle !== [];
    }

    /** @phpstan-assert-if-true '' $key */
    private function hasNoSectionKey(string $key): bool
    {
        return $key === '';
    }
}
