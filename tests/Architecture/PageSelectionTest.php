<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageSelectionScan;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Each partial selection of the frontend matched to the backend read it lands on: a fixture pair per fault, the failing
 * file reported at its triggering line with the PHP file and line that builds too much, and its partner passing.
 */
#[TimeLimit(seconds: 10, reason: 'Each test starts the TypeScript scanner in Node, which takes seconds under load.')]
final class PageSelectionTest extends TestCase
{
    private const string FIXTURES = 'tests/Deprecated/Fixtures/NativeDelivery/Selections';

    #[TimeLimit(seconds: 60, reason: 'It reads every Vue and TypeScript file of core and the domains.')]
    public function test_selected_page_values_can_load_independently(): void
    {
        $sources = PageSelectionScan::sources();
        $scan = new PageSelectionScan($sources, PageSelectionScan::backendSources());

        $this->assertNoFindings(ArchitectureTester::findingsByFile($scan, $sources));
    }

    public function test_a_selected_leaf_whose_resolver_builds_the_whole_tree_is_reported(): void
    {
        $found = self::findingsIn('WholeTree', ['pages/TestsBadge.vue', 'pages/LatestBadge.vue']);

        $this->assertSame([
            "7\t".PageSelectionScan::WHOLE_TREE.': tests reads latest but builds runs, inputs '
                .'('.self::FIXTURES.'/WholeTree/TestPanelData.php:20)',
        ], $found['pages/TestsBadge.vue']);
        $this->assertSame([], $found['pages/LatestBadge.vue']);
    }

    public function test_a_resolver_that_builds_a_sibling_root_is_reported_and_a_required_read_passes(): void
    {
        $folder = self::FIXTURES.'/SiblingRead';
        $found = self::findingsIn('SiblingRead', ['pages/UnreadBadge.vue', 'pages/InboxBadge.vue']);

        $this->assertSame([
            "7\t".PageSelectionScan::SIBLING_READ.': unreadCount builds members '
                ."({$folder}/UnreadThroughMembersResolver.php uses "
                .'Tests\Fixtures\NativeDelivery\Selections\SiblingRead\ChatMembersResolver, '
                ."declared at {$folder}/ChatPage.php:16)",
        ], $found['pages/UnreadBadge.vue']);
        $this->assertSame([], $found['pages/InboxBadge.vue']);
    }

    public function test_a_dotted_selection_is_reported_and_an_independent_root_passes(): void
    {
        $found = self::findingsIn('DottedObject', ['pages/LayoutItems.vue', 'pages/ResultItems.vue']);

        $this->assertSame([
            "7\t".PageSelectionScan::DOTTED_OBJECT.': layout.items builds layout '
                .'('.self::FIXTURES.'/DottedObject/ListPage.php:16)',
        ], $found['pages/LayoutItems.vue']);
        $this->assertSame([], $found['pages/ResultItems.vue']);
    }

    public function test_an_excess_selection_is_reported_and_a_joint_change_passes(): void
    {
        $page = self::FIXTURES.'/ExcessSelection/ProjectDialogPage.php';
        $found = self::findingsIn('ExcessSelection', ['pages/FolderOpen.vue', 'pages/AssignmentMove.vue']);

        $this->assertSame([
            "7\t".PageSelectionScan::EXCESS_SELECTION.": githubAccount ({$page}:23)",
            "7\t".PageSelectionScan::EXCESS_SELECTION.": latestImport ({$page}:24)",
        ], $found['pages/FolderOpen.vue']);
        $this->assertSame([], $found['pages/AssignmentMove.vue']);
    }

    public function test_an_unknown_key_is_reported_and_a_registered_key_family_passes(): void
    {
        $found = self::findingsIn('UnknownKey', ['pages/MysteryList.vue', 'pages/PhaseTasks.vue']);

        $this->assertSame(
            ["6\t".PageSelectionScan::UNKNOWN_KEY.': no page declares mysteryList'],
            $found['pages/MysteryList.vue'],
        );
        $this->assertSame([], $found['pages/PhaseTasks.vue']);
    }

    public function test_every_call_site_form_is_followed_to_the_root_it_selects(): void
    {
        $root = self::FIXTURES.'/CallSites/CallSitePage.php:21';
        $dotted = PageSelectionScan::DOTTED_OBJECT.": panel.items builds panel ({$root})";
        $found = self::findingsIn('CallSites', [
            'pages/CallSites/Failing.vue',
            'pages/CallSites/Passing.vue',
            'pages/CallSites/PageOne.vue',
            'pages/CallSites/PageTwo.vue',
            'components/PagerLink.vue',
            'components/SharedFailing.vue',
            'components/SharedPassing.vue',
        ]);

        $this->assertSame([
            "8\t".PageSelectionScan::UNKNOWN_KEY.': no page declares mysteryLive',
            "10\t{$dotted}",
            "13\t{$dotted}",
            "17\t{$dotted}",
            "21\t{$dotted}",
            "26\t{$dotted}",
            "27\t{$dotted}",
            "28\t{$dotted}",
            "29\t{$dotted}",
        ], $found['pages/CallSites/Failing.vue']);
        $this->assertSame(["5\t{$dotted}"], $found['components/SharedFailing.vue']);
        $this->assertSame([], $found['pages/CallSites/Passing.vue']);
        $this->assertSame([], $found['components/SharedPassing.vue']);
        $this->assertSame([], $found['components/PagerLink.vue']);
    }

    /**
     * Each named frontend file's findings, relative to the fixture's resources/js folder, read against the PHP files
     * of the same fixture.
     *
     * @param  list<string>  $names
     * @return array<string, list<string>>
     */
    private static function findingsIn(string $fixture, array $names): array
    {
        $folder = base_path(self::FIXTURES."/{$fixture}");
        $paths = array_map(fn (string $name) => "{$folder}/resources/js/{$name}", $names);
        $backend = glob("{$folder}/*.php") ?: [];
        $found = [];

        foreach (ArchitectureTester::findingsByFile(new PageSelectionScan($paths, $backend), $paths) as $path => $faults) {
            $found[substr($path, strlen("{$folder}/resources/js/"))] = array_map(
                fn (string $fault) => str_replace(base_path().'/', '', $fault),
                $faults,
            );
        }

        self::assertEqualsCanonicalizing($names, array_keys($found));

        return $found;
    }
}
