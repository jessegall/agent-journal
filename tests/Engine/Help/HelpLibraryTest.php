<?php

declare(strict_types=1);

namespace Tests\Engine\Help;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\DomainFolder;
use App\Engine\Help\HelpFolder;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpReader;
use App\Engine\Help\HelpSubject;
use App\Engine\Options\Some;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Engine\Texts\TextSection;
use Domain\Automation\Dto\BoundedCheck;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

/**
 * The domain of a Composer package holds one help file and nothing else for it.
 */
#[TestSubject(HelpLibrary::class)]
final class HelpLibraryTest extends EngineTestCase
{
    use MigratesFixtures;

    public function test_a_help_folder_accepts_an_extension_icon(): void
    {
        $this->actor();
        $path = DomainFolder::pathOf(new TestExtensionDomain()).'/'.HelpLibrary::FOLDER;
        $icon = new ExtensionIcon('test-extension:note');
        $folder = new HelpFolder($path, 'test-extension', 'Notes', new Some($icon));

        $subject = $this->app->make(HelpReader::class)->subjectIn($folder)->get();

        $this->assertEquals($icon, $subject->icon);
    }

    public function test_one_file_in_a_package_is_a_subject_of_the_help_with_its_title(): void
    {
        $this->migrateFixtures(new TestExtensionDomain()->migrations());

        $this->actor();

        $subject = $this->library()->subjectOf('test-extension')->get();

        $this->assertSame(__('test_extension.domain.title'), $subject->title);
        $this->assertCount(1, $subject->pages);
        $this->assertStringStartsWith("# {$subject->pages[0]->title}\n", self::notes());

        $this->get('/help/subjects/test-extension/notes')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('article.title', $subject->pages[0]->title)
            ->where('article.outline.0.text', self::isHeading(...)));
    }

    public function test_an_agent_finds_the_file_of_the_package_with_its_search(): void
    {
        $this->actor();

        $hits = $this->app->make(Search::class)->findEverywhere(new SearchQuery('kingfisher', 20));

        $this->assertSame(
            ['help:test-extension/notes'],
            array_map(static fn (SearchHit $hit): string => $hit->record->toText(), $hits),
        );
    }

    public function test_the_values_of_the_code_stand_in_a_page_and_no_placeholder_is_left(): void
    {
        $this->actor();

        $filled = $this->library()->pageOf('automation/checks')->get();

        $this->assertStringContainsString('gets '.BoundedCheck::SECONDS.' seconds', $filled->text);

        foreach ($this->library()->subjects() as $subject) {
            foreach ($subject->pages as $page) {
                $this->assertStringNotContainsString('{{', $page->text, $page->id());
            }
        }
    }

    public function test_no_page_opens_a_quote_with_a_mark_the_reader_does_not_know(): void
    {
        $this->actor();

        foreach ($this->library()->subjects() as $subject) {
            foreach ($subject->pages as $page) {
                $text = preg_replace('/'.TextSection::NOTE_MARK.'/', '', $page->text);

                $this->assertDoesNotMatchRegularExpression('/^> \[!/m', $text, $page->id());
            }
        }
    }

    public function test_the_engine_and_the_domains_stand_in_the_order_their_files_give(): void
    {
        $this->actor();

        $keys = array_map(static fn (HelpSubject $subject): string => $subject->key, $this->library()->subjects());
        $expected = ['tasks', 'processes', 'automation', 'settings', 'test-extension'];

        $this->assertSame($expected, array_values(array_intersect($keys, $expected)));
    }

    public function test_an_id_no_page_has_gives_none(): void
    {
        $this->actor();

        $this->assertTrue($this->library()->pageOf('tasks/nothing')->isEmpty());
        $this->assertTrue($this->library()->pageOf('nothing')->isEmpty());
        $this->assertSame('Pages', $this->library()->pageOf('guide/pages')->get()->title);
    }

    /**
     * The text of the one help file of the package.
     */
    private static function notes(): string
    {
        return File::get(DomainFolder::pathOf(new TestExtensionDomain()).'/'.HelpLibrary::FOLDER.'/notes.md');
    }

    /**
     * Whether the words are a heading in that file.
     */
    private static function isHeading(string $words): bool
    {
        return str_contains(self::notes(), "\n## {$words}\n");
    }

    /**
     * The help of this journal.
     */
    private function library(): HelpLibrary
    {
        return $this->app->make(HelpLibrary::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
