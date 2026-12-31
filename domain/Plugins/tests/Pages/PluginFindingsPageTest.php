<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginFindingsPage;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsFindings;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginFindingsPage::class)]
final class PluginFindingsPageTest extends PluginPageTestCase
{
    use SeedsFindings;

    private ProjectPluginResource $choice;

    private PluginCheckRun $run;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->choice = $this->choiceWithRules();
        $this->run = $this->runWithFindings($this->choice);
    }

    public function test_a_rule_shows_what_it_means_how_to_repair_it_and_its_files_with_the_most_first(): void
    {
        $this->get($this->address(['rule' => ['inline-note']]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/Findings')
            ->where('list.title', 'Inline note')
            ->where('list.count', 3)
            ->where('list.total', 4)
            ->where('list.open', null)
            ->where('list.rule.meaning', 'The note stands on one line.')
            ->where('list.rule.repair', 'Give it lines of its own.')
            ->where('list.rule.skill', 'Words')
            ->where('list.rule.wrong', '/** Note. */')
            ->where('list.rule.files', 2)
            ->where('list.files.0.path', 'src/Order.php')
            ->where('list.files.0.count', 2)
            ->where('list.files.0.firstId', $this->idAt('src/Order.php', 5))
            ->where('list.firstId', $this->idAt('src/Order.php', 5))
            ->etc());
    }

    public function test_a_finding_stands_in_its_walk_through_the_fullest_file_first(): void
    {
        $address = $this->address(['rule' => ['inline-note'], 'at' => $this->idAt('src/Order.php', 11)]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('list.open.line', 11)
            ->where('list.open.position', 2)
            ->where('list.open.count', 3)
            ->where('list.open.previousId', $this->idAt('src/Order.php', 5))
            ->where('list.open.nextId', $this->idAt('src/Basket.php', 2))
            ->where('list.open.nextFileId', $this->idAt('src/Basket.php', 2))
            ->where('list.open.marks.0.isListed', true)
            ->where('list.open.marks.1.rule', 'Short if')
            ->where('list.open.marks.1.isListed', false)
            ->etc());
    }

    public function test_each_line_of_a_file_carries_what_the_check_says_of_it_and_nothing_where_it_says_nothing(): void
    {
        $this->run = $this->checkRunOf($this->choice, ['state' => 'findings', 'findings_count' => 2], [
            ['path' => 'src/Order.php', 'line' => 3, 'rule' => 'inline-note', 'text' => 'The note trails the code.'],
            ['path' => 'src/Order.php', 'line' => 9, 'rule' => 'inline-note'],
        ]);
        $address = $this->address(['rule' => ['inline-note'], 'at' => $this->idAt('src/Order.php', 3)]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('list.open.text', 'The note trails the code.')
            ->where('list.open.marks.0.text', 'The note trails the code.')
            ->where('list.open.marks.1.text', null)
            ->etc());
    }

    public function test_findings_of_several_rules_open_at_the_first(): void
    {
        $this->get($this->address([]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('list.rule', null)
            ->where('list.open.id', $this->idAt('src/Order.php', 5))
            ->where('list.open.count', 4)
            ->etc());
    }

    public function test_the_code_comes_after_the_page_with_the_method_each_line_belongs_to(): void
    {
        $this->containerReads(base64_encode(self::CODE));

        $address = $this->address(['rule' => ['inline-note'], 'at' => $this->idAt('src/Order.php', 5)]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('code')
            ->loadDeferredProps(fn (AssertableInertia $loaded) => $loaded
                ->where('code.path', 'src/Order.php')
                ->where('code.text', self::CODE)
                ->where('code.names', [
                    5 => 'lines()',
                    8 => 'lines()',
                    11 => 'FIRST',
                ])
                ->etc())
            ->etc());
    }

    public function test_a_file_whose_copy_is_gone_leaves_the_text_of_the_line(): void
    {
        $this->containerReads('', 1);

        $address = $this->address(['rule' => ['inline-note'], 'at' => $this->idAt('src/Order.php', 5)]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('list.open.text', '/** The lines. */')
            ->loadDeferredProps(fn (AssertableInertia $loaded) => $loaded->where('code.text', null)->etc())
            ->etc());
    }

    public function test_someone_who_does_not_own_the_journal_finds_nothing(): void
    {
        $this->assertHiddenFromOthers([$this->address([])]);
    }

    /**
     * The id of the finding at the line of the file.
     */
    private function idAt(string $path, int $line): string
    {
        return $this->run->findings()
            ->where('path', $path)
            ->get()
            ->sole(static fn (PluginFinding $finding): bool => $finding->line === $line)
            ->id;
    }

    /**
     * The address of the page of the run.
     *
     * @param  array<string, mixed>  $query
     */
    private function address(array $query): string
    {
        return route('plugins.findings.index', [$this->run->plugin_id, $this->run->id, ...$query]);
    }
}
