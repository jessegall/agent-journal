<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Domains\NavigationSection;
use App\Engine\Extensions\Data\ExtensionMenuRowData;
use App\Engine\Extensions\Reading\ExtensionReader;
use App\Engine\Extensions\Reading\SyntaxFile;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionReader::class)]
final class ExtensionReaderTest extends EngineTestCase
{
    public function test_the_first_extension_guide_passes_the_reader(): void
    {
        $guide = File::get(base_path('docs/extension-development/first-extension.md'));

        preg_match_all('/\*\*`([^`]+)`\*\*\s*```(?:php|json)\n(.*?)\n```/s', $guide, $blocks, PREG_SET_ORDER);

        $files = [];

        foreach ($blocks as $block) {
            if (str_starts_with($block[2], '<?php') || str_starts_with($block[2], '{')) {
                if (str_starts_with($block[2], '<?php')) {
                    $this->assertTrue(SyntaxFile::parse($block[2])->isDefined(), $block[1]);
                } else {
                    json_decode($block[2], true, flags: JSON_THROW_ON_ERROR);
                }

                $files[$block[1]] = $block[2];
            }
        }

        $this->assertArrayHasKey('composer.json', $files);
        $this->assertArrayHasKey('src/Models/BoxLabel.php', $files);

        preg_match('/\*\*`src\/BoxLabelsDomain\.php`\*\*\s*```php\n(use App\\\\Engine\\\\Domains\\\\NavigationItem;.*?)\n```/s', $guide, $changed);

        $this->assertNotEmpty($changed);

        preg_match('/\A(.*?)\n\n(#\[Registers\(.*?\)\])/s', $changed[1], $parts);

        $this->assertCount(3, $parts);

        $domain = $files['src/BoxLabelsDomain.php'];
        $domain = str_replace('use Override;', $parts[1]."\nuse Override;", $domain);

        $files['src/BoxLabelsDomain.php'] = str_replace('#[Registers]', $parts[2], $domain);

        $reading = new ExtensionReader()->read($files);

        $this->assertSame([], $reading->refusals);
        $this->assertContains('Domain\\BoxLabels\\Http\\Pages\\BoxLabelsIndexPage', $reading->facts->pages);

        $broken = $files;

        $broken['src/Models/BoxLabel.php'] = str_replace(
            '#[ReloadSignal(BoxLabelEvent::class)]',
            '#[ReloadSignal(BoxLabelCreated::class)]',
            $broken['src/Models/BoxLabel.php'],
        );

        $this->assertNotSame($files['src/Models/BoxLabel.php'], $broken['src/Models/BoxLabel.php']);
        $this->assertNotEmpty(new ExtensionReader()->read($broken)->refusals);

        $chapters = [];

        foreach (['records', 'commands-and-events', 'pages', 'domain-class'] as $name) {
            $chapter = File::get(base_path("docs/extension-development/{$name}.md"));

            preg_match_all('/\*\*`([^`]+)`\*\*\s*```(?:php|json)\n(.*?)\n```/s', $chapter, $examples, PREG_SET_ORDER);

            $chapterFiles = [];

            foreach ($examples as $example) {
                if (str_starts_with($example[2], '<?php') || str_starts_with($example[2], '{')) {
                    if (str_starts_with($example[2], '<?php')) {
                        $this->assertTrue(SyntaxFile::parse($example[2])->isDefined(), "{$name}: {$example[1]}");
                    } else {
                        json_decode($example[2], true, flags: JSON_THROW_ON_ERROR);
                    }

                    $chapterFiles[$example[1]] = $example[2];
                }
            }

            $reading = new ExtensionReader()->read(array_replace($files, $chapterFiles));

            $this->assertSame([], $reading->refusals, $name);

            $chapters[$name] = $chapterFiles;
        }

        foreach ($chapters as $firstName => $first) {
            foreach ($chapters as $secondName => $second) {
                if ($firstName === $secondName) {
                    continue;
                }

                $reading = new ExtensionReader()->read(array_replace($files, $first, $second));

                $this->assertSame([], $reading->refusals, "{$firstName} and {$secondName}");
            }
        }
    }

    public function test_a_page_cannot_listen_for_an_event_class(): void
    {
        $files = SmallPackage::files(files: [
            'src/LabelCreated.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                final class LabelCreated implements \App\Engine\Bus\Contracts\BusMessage {}
                PHP,
            'src/LabelsPage.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                #[\App\Engine\Records\Attributes\ReloadSignal(LabelCreated::class)]
                final class LabelsPage {}
                PHP,
        ]);

        $reading = new ExtensionReader()->read($files);

        $this->assertNotEmpty($reading->refusals);
        $this->assertStringContainsString('LabelCreated', $reading->refusals[0]->words());
    }

    public function test_a_page_can_listen_for_an_event_group(): void
    {
        $files = SmallPackage::files(files: [
            'src/LabelEvent.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                interface LabelEvent extends \App\Engine\Bus\Contracts\BusMessage {}
                PHP,
            'src/LabelsPage.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                #[\App\Engine\Records\Attributes\ReloadSignal(LabelEvent::class)]
                final class LabelsPage {}
                PHP,
        ]);

        $this->assertSame([], new ExtensionReader()->read($files)->refusals);
    }

    public function test_a_resolver_cannot_listen_for_an_event_class(): void
    {
        $files = SmallPackage::files(files: [
            'src/LabelCreated.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                final class LabelCreated implements \App\Engine\Bus\Contracts\BusMessage {}
                PHP,
            'src/LabelsPage.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                #[\App\Http\Attributes\DataResolver(LabelsReader::class, reloadSignals: [LabelCreated::class])]
                final class LabelsPage {}
                PHP,
        ]);

        $reading = new ExtensionReader()->read($files);

        $this->assertNotEmpty($reading->refusals);
        $this->assertStringContainsString('LabelCreated', $reading->refusals[0]->words());
    }

    public function test_a_group_can_extend_another_group(): void
    {
        $files = SmallPackage::files(files: [
            'src/LabelEvent.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                interface BaseEvent extends \App\Engine\Bus\Contracts\BusMessage {}
                interface LabelEvent extends BaseEvent {}
                PHP,
            'src/LabelsPage.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                #[\App\Engine\Records\Attributes\ReloadSignal(LabelEvent::class)]
                final class LabelsPage {}
                PHP,
        ]);

        $this->assertSame([], new ExtensionReader()->read($files)->refusals);
    }

    public function test_a_group_with_an_unknown_parent_is_not_refused(): void
    {
        $files = SmallPackage::files(files: [
            'src/LabelEvent.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                interface LabelEvent extends \External\Event {}
                PHP,
            'src/LabelsPage.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                #[\App\Engine\Records\Attributes\ReloadSignal(LabelEvent::class)]
                final class LabelsPage {}
                PHP,
        ]);

        $this->assertSame([], new ExtensionReader()->read($files)->refusals);
    }

    public function test_circular_interfaces_do_not_form_a_sent_group(): void
    {
        $files = SmallPackage::files(files: [
            'src/LabelEvent.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                interface LabelEvent extends OtherEvent {}
                interface OtherEvent extends LabelEvent {}
                PHP,
            'src/LabelsPage.php' => <<<'PHP'
                <?php
                namespace Domain\BoxLabels;
                #[\App\Engine\Records\Attributes\ReloadSignal(LabelEvent::class)]
                final class LabelsPage {}
                PHP,
        ]);

        $this->assertNotEmpty(new ExtensionReader()->read($files)->refusals);
    }

    public function test_the_example_extension_says_what_it_is_without_running(): void
    {
        $folder = base_path('tests/Fixtures/Packages/test-extension');
        $files = [];

        foreach (File::allFiles($folder) as $file) {
            $path = $file->getRelativePathname();

            if (! str_starts_with($path, 'tests/')) {
                $files[$path] = $file->getContents();
            }
        }

        $reading = new ExtensionReader()->read($files);
        $facts = $reading->facts;

        $this->assertSame([], $reading->refusals);
        $this->assertSame('journal/test-extension', $facts->package->get());
        $this->assertSame('Test extension', $facts->title->get());
        $this->assertSame('MIT', $facts->license->get());
        $this->assertSame(['Test extension'], array_column($facts->domainTexts, 'title'));
        $this->assertSame(
            [AgentsDomain::class, ChatDomain::class, InboxesDomain::class],
            $facts->requiredDomains,
        );
        $this->assertContains('Domain\\Scripts\\ScriptsDomain', $facts->disables);
        $this->assertSame([
            'test_notes_start_reader',
            'test_notes_add',
            'test_notes_read_agent',
            'test_notes_read_messages',
            'test_notes_read_chats',
        ], $facts->tools);
        $this->assertSame(['test-note', 'test-extension-program-allowance'], $facts->recordTypes);
        $this->assertCount(2, $facts->states);

        $this->assertSame(['test-notes.index'], array_map(
            static fn (ExtensionMenuRowData $row): string => $row->route,
            $facts->navigation,
        ));

        $this->assertTrue($facts->changesMenu);
        $this->assertSame(['test_extension_notes', 'test_extension_program_allowances'], $facts->tables);
        $this->assertSame([
            '2027_01_10_100000_create_test_extension_notes_table',
            '2027_03_28_110000_create_test_extension_program_allowances_table',
        ], $facts->migrations);
        $this->assertSame([], $facts->unread);
    }

    public function test_the_facts_of_several_domains_are_those_of_all_of_them(): void
    {
        $migration = static fn (string $table): string => "<?php\n\\Illuminate\\Support\\Facades\\Schema::create("
            ."'{$table}', null);\n";

        $reading = new ExtensionReader()->read(LibraryPackage::files(
            files: [
                'domain/Loans/database/migrations/2027_03_01_000000_loans.php' => $migration('library_loans'),
                'domain/Shelves/database/migrations/2027_03_02_000000_shelves.php' => $migration('library_shelves'),
                'domain/Loans/resources/instructions/loans.md' => 'Lend.',
            ],
            needs: ['Loans' => ['Shelves']],
        ));

        $this->assertSame([], $reading->refusals);
        $this->assertSame('Library', $reading->facts->title->get());

        $this->assertSame(
            ['Library\\Shelves\\ShelvesDomain', 'Library\\Loans\\LoansDomain'],
            $reading->facts->domains,
        );

        $this->assertSame(['Shelves', 'Loans'], array_column($reading->facts->domainTexts, 'title'));
        $this->assertSame([], $reading->facts->requiredDomains);
        $this->assertSame(['library_loans', 'library_shelves'], $reading->facts->tables);
        $this->assertSame(['domain/Loans/resources/instructions/loans.md'], $reading->facts->agentTexts);
    }

    public function test_a_menu_row_keeps_the_part_of_the_menu_and_its_place(): void
    {
        $domain = <<<'PHP'
            <?php

            namespace Domain\BoxLabels;

            use App\Engine\Domains\Navigation;
            use App\Engine\Domains\NavigationItem;
            use App\Engine\Domains\NavigationSection;
            use App\Enums\Icon;

            final class BoxLabelsDomain
            {
                public function navigation(): Navigation
                {
                    return Navigation::of(new NavigationItem(
                        'labels.index',
                        'Labels',
                        Icon::Tag,
                        section: NavigationSection::Work,
                        position: 40,
                    ));
                }
            }
            PHP;

        $files = SmallPackage::files(files: ['src/BoxLabelsDomain.php' => $domain]);
        $row = $this->app->make(ExtensionReader::class)->read($files)->facts->navigation[0];

        $this->assertSame([NavigationSection::Work, 40], [$row->section, $row->position]);
    }

    public function test_a_page_has_the_title_only_it_has_and_a_card_is_no_page(): void
    {
        $domain = <<<'PHP'
            <?php

            namespace Domain\BoxLabels;

            use App\Engine\Domains\Attributes\Registers;

            #[Registers(pages: [
                'Domain\\BoxLabels\\RoundPage',
                'Domain\\BoxLabels\\LabelsIndexPage',
                'Domain\\BoxLabels\\LabelNewPage',
                'Domain\\BoxLabels\\ChatLabels',
            ])]
            final class BoxLabelsDomain {}
            PHP;

        $class = static fn (string $body): string => "<?php\n\nnamespace Domain\\BoxLabels;\n\n{$body}\n";

        $facts = new ExtensionReader()->read(SmallPackage::files(files: [
            'src/BoxLabelsDomain.php' => $domain,
            'src/Layout.php' => $class('abstract class Layout { public function title() { return __("labels.title"); } }'),
            'src/RoundPage.php' => $class('final class RoundPage { public function title() { return "Round hours"; } }'),
            'src/LabelsIndexPage.php' => $class('final class LabelsIndexPage extends Layout {}'),
            'src/LabelNewPage.php' => $class('final class LabelNewPage extends Layout {}'),
            'src/ChatLabels.php' => $class('#[\\App\\Http\\Screens\\Attributes\\ChildCard] final class ChatLabels {}'),
            'lang/en/labels.php' => "<?php\n\nreturn ['title' => 'Labels'];\n",
        ]))->facts;

        $this->assertNotContains('Domain\\BoxLabels\\ChatLabels', $facts->pages);
        $this->assertCount(3, $facts->pages);
        $this->assertSame(['Domain\\BoxLabels\\RoundPage' => 'Round hours'], $facts->pageTitles);
    }

    public function test_a_value_that_is_worked_out_is_left_out_and_marked(): void
    {
        $domain = <<<'PHP'
            <?php

            namespace Domain\BoxLabels;

            use App\Engine\Domains\Navigation;
            use Illuminate\Support\Facades\Schema;

            final class BoxLabelsDomain
            {
                public function navigation(): Navigation
                {
                    return $this->menu();
                }

                public function settings(): array
                {
                    return $this->choices();
                }
            }
            PHP;

        $migration = "<?php\n\\Illuminate\\Support\\Facades\\Schema::create(\$this->table(), null);\n";

        $facts = new ExtensionReader()->read(SmallPackage::files(files: [
            'src/BoxLabelsDomain.php' => $domain,
            'database/migrations/2027_03_01_000000_labels.php' => $migration,
        ]))->facts;

        $this->assertTrue($facts->changesMenu);
        $this->assertSame([], $facts->tables);
        $this->assertEqualsCanonicalizing(['settings', 'tables'], $facts->unread);
    }

    #[TestWith(['exit(1);'])]
    #[TestWith(["throw new \\Exception('loaded');"])]
    public function test_files_that_would_throw_when_loaded_are_only_read(string $code): void
    {
        $reading = new ExtensionReader()->read(SmallPackage::files(files: [
            'src/BoxLabelsDomain.php' => "<?php\n\nnamespace Domain\\BoxLabels;\n\n{$code}\n\nfinal class BoxLabelsDomain {}\n",
            'database/migrations/2027_03_01_000000_boom.php' => "<?php\n{$code}\n",
            'lang/en/box_labels.php' => "<?php\n{$code}\n",
        ]));

        $this->assertSame([], $reading->refusals);
        $this->assertFalse(class_exists('Domain\\BoxLabels\\BoxLabelsDomain', false));
    }

    public function test_an_author_stands_only_among_those_it_says_it_is_made_by(): void
    {
        $facts = new ExtensionReader()->read(SmallPackage::files(composer: [
            'authors' => [['name' => "Ada\u{202E} Byron\n"]],
        ]))->facts;

        $this->assertSame(['Ada Byron'], $facts->authors);
        $this->assertSame(1, substr_count($facts->toJson(), 'Ada Byron'));
    }

    public function test_a_text_of_the_maker_is_one_line_of_at_most_its_length(): void
    {
        $facts = new ExtensionReader()->read(SmallPackage::files(composer: [
            'description' => str_repeat("labels\n", 100),
        ]))->facts;

        $this->assertSame(300, mb_strlen($facts->description->get()));
        $this->assertStringNotContainsString("\n", $facts->description->get());
    }
}
