<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainFolder;
use App\Engine\Help\HelpGuide;
use App\Engine\Help\HelpGuideReader;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpPage;
use App\Engine\Help\HelpReader;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Http\Data\OutlineEntryData;
use App\Http\Data\Reading\ReadingBlockData;
use App\Http\Data\Reading\ReadingCodeData;
use App\Http\Help\HelpArticleBuilder;
use App\Http\Help\HelpLinkReader;
use App\Http\Support\SafeMarkdown;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Every help page the journal ships leads where it says: its links open, and the tools, settings and pages it names are
 * there.
 */
#[TestSubject(HelpLinkReader::class)]
final class HelpLinkReaderTest extends EngineTestCase
{
    /**
     * A link in Markdown, with what it leads to.
     */
    private const string LINK = '/\]\(([^)\s]+)\)/';

    /**
     * A name written as that of a tool, such as tasks_create.
     */
    private const string TOOL_NAME = '/`([a-z]+(?:_[a-z]+)+)`/';

    /**
     * @var array<string, list<string>>
     */
    private array $anchors = [];

    public function test_every_link_of_every_page_opens(): void
    {
        $this->readAsOwner();

        $links = $this->app->make(HelpLinkReader::class);
        $broken = [];

        foreach ($this->pages() as $page) {
            foreach (self::linksOf($page) as $written) {
                if ($links->findAddressOf($written, $page)->isEmpty() || $this->isBrokenLink($written, $page)) {
                    $broken[] = "{$page->id()}: {$written}";
                }
            }
        }

        $this->assertSame([], $broken);
    }

    public function test_every_code_example_of_every_page_has_a_language_and_a_text(): void
    {
        $this->readAsOwner();

        $articles = $this->app->make(HelpArticleBuilder::class);
        $empty = [];
        $count = 0;

        foreach ($this->pages() as $page) {
            foreach (self::codesOf($articles->textOf($page)->blocks) as $code) {
                $count++;

                if (trim($code->code) === '' || $code->label->isEmpty()) {
                    $empty[] = $page->id();
                }
            }
        }

        $this->assertGreaterThan(0, $count);
        $this->assertSame([], $empty);
    }

    public function test_no_page_about_a_subject_names_a_tool_that_is_not_there(): void
    {
        $this->readAsOwner();

        $links = $this->app->make(HelpLinkReader::class);
        $gone = [];

        foreach ($this->app->make(HelpLibrary::class)->subjects() as $subject) {
            foreach ($subject->pages as $page) {
                preg_match_all(self::TOOL_NAME, $page->text, $found);

                foreach ($found[1] as $name) {
                    if ($links->findAddressOf("tool:{$name}", $page)->isEmpty()) {
                        $gone[] = "{$page->id()}: {$name}";
                    }
                }
            }
        }

        $this->assertSame([], $gone);
    }

    public function test_every_placeholder_in_a_file_is_one_the_journal_fills(): void
    {
        $composer = $this->app->make(InstructionComposer::class);
        $files = $this->helpFiles();

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $composer->assertPlaceholdersKnown(File::get($file));
        }
    }

    /**
     * Signs an owner in, who may open every page a help page can lead to.
     */
    private function readAsOwner(): void
    {
        $owner = $this->actingOwner();
    }

    /**
     * Every page of the help.
     *
     * @return non-empty-list<HelpPage>
     */
    private function pages(): array
    {
        return $this->app->make(HelpLibrary::class)->pages();
    }

    /**
     * The help files of the journal itself and of its domains.
     *
     * @return list<string>
     */
    private function helpFiles(): array
    {
        $ending = '/*'.HelpReader::EXTENSION;

        $folders = array_map(
            static fn (Domain $domain): string => DomainFolder::pathOf($domain).'/'.HelpLibrary::FOLDER,
            $this->app->make(Journal::class)->domains()->make(),
        );

        return array_merge(
            File::glob(base_path(HelpLibrary::FOLDER)."/*{$ending}"),
            ...array_map(static fn (string $folder): array => File::glob($folder.$ending), $folders),
        );
    }

    /**
     * What the links of the page lead to, without those in its code examples.
     *
     * @return list<string>
     */
    private static function linksOf(HelpPage $page): array
    {
        preg_match_all(self::LINK, (string) preg_replace('/^```.*?^```/ms', '', $page->text), $found);

        return $found[1];
    }

    /**
     * Whether the link names a heading that is not on the page it leads to, or a file the journal does not have.
     */
    private function isBrokenLink(string $written, HelpPage $page): bool
    {
        [$target, $anchor] = [...explode('#', $written, 2), ''];

        if (preg_match('/^(https?|tool|setting|page):/', $target) === 1) {
            return false;
        }

        $linked = $this->linkedPage($target, $page);

        if ($linked === null) {
            return ! File::exists(base_path(HelpGuideReader::FOLDER."/{$target}"));
        }

        return $anchor !== '' && ! in_array("heading-{$anchor}", $this->anchorsOf($linked), true);
    }

    /**
     * The page the link leads to; none for a file that is no page of the help.
     */
    private function linkedPage(string $target, HelpPage $page): HelpPage|null
    {
        if ($target === '') {
            return $page;
        }

        $file = $target === HelpGuideReader::OPENING_FILE ? HelpGuide::OPENING.HelpReader::EXTENSION : $target;
        $guideId = HelpGuide::KEY.HelpPage::SEPARATOR.Str::beforeLast($file, HelpReader::EXTENSION);
        $id = str_starts_with($target, 'help:') ? Str::after($target, ':') : $guideId;

        return $this->app->make(HelpLibrary::class)->pageOf($id)->getOrElse(null);
    }

    /**
     * The places on the page a link can lead to.
     *
     * @return list<string>
     */
    private function anchorsOf(HelpPage $page): array
    {
        return $this->anchors[$page->id()] ??= array_map(
            static fn (OutlineEntryData $entry): string => $entry->anchor,
            SafeMarkdown::outlineOf($page->text),
        );
    }

    /**
     * The code examples in the blocks.
     *
     * @param  list<ReadingBlockData>  $blocks
     * @return list<ReadingCodeData>
     */
    private static function codesOf(array $blocks): array
    {
        return array_merge([], ...array_map(static fn (ReadingBlockData $block): array => $block->codes, $blocks));
    }
}
