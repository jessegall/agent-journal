<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Mcp\Tools\SearchDesignSystemsTool;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SearchDesignSystemsTool::class)]
final class SearchDesignSystemsToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDesignSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_words_give_the_best_components_with_their_use_classes_and_files(): void
    {
        [$owner, $agent, $id] = $this->shop();

        $this->approveFor($owner, $id);

        $this->search($agent, ['words' => 'progress'])
            ->assertHasNoErrors()
            ->assertSee([
                '"title":"Spoke"',
                '"version":1',
                '"components":[{"name":"ProgressBar","use":"ProgressBar shows how far a repair is."',
                '"classes":["spoke-progress"]',
                '"components/ProgressBar/README.md","components/ProgressBar/preview.html"',
            ])
            ->assertDontSee('TableRow');

        $this->search($agent, ['words' => 'row with a button'])
            ->assertSee(['"components":[{"name":"TableRow"', '"name":"Button"']);

        $this->search($agent, ['words' => 'spoke-progress'])->assertSee('"components":[{"name":"ProgressBar"');
        $this->search($agent, ['words' => 'Fortschritt für die Liste'])->assertSee('"components":[{"name":"Liste"');
    }

    public function test_words_find_rules_colours_and_sizes_too(): void
    {
        [$owner, $agent, $id] = $this->shop();

        $this->approveFor($owner, $id);

        $this->search($agent, ['words' => 'blue colour'])->assertSee([
            '"color.blue":{"light":"#2f6cc9","dark":"#82b1f5"}',
            'Spoke: Blue is for what you do next.',
        ]);

        $this->search($agent, ['words' => 'text size'])->assertSee('"textSize.text-body":"14px"');
    }

    public function test_without_words_every_component_stands_in_its_group_with_one_line(): void
    {
        [$owner, $agent, $id] = $this->shop();

        $this->approveFor($owner, $id);

        $this->search($agent, [])->assertSee([
            '"components":4',
            '"Components: Feedback":["ProgressBar: ProgressBar shows how far a repair is."]',
            '"Components / Lists":["Liste: Die Liste zeigt jeden Auftrag auf einer Zeile.","TableRow: ',
            '"Other":["Button: Button books a repair."]',
        ]);
    }

    public function test_at_most_twenty_components_are_given_with_how_many_more_there_are(): void
    {
        $files = [];

        foreach (range(1, 23) as $number) {
            $files["components/Card{$number}/README.md"] = "Card {$number} holds one order.";
        }

        [$owner, $agent, $id] = $this->shop($files);

        $this->approveFor($owner, $id);

        $this->search($agent, ['words' => 'order'])->assertSee('"moreComponents":3');
    }

    public function test_the_files_of_a_version_are_read_once_and_kept(): void
    {
        [$owner, $agent, $id] = $this->shop();

        $this->approveFor($owner, $id);

        $this->search($agent, ['words' => 'progress'])->assertHasNoErrors();

        Storage::disk('artifacts')->delete(Storage::disk('artifacts')->allFiles());

        $this->search($agent, ['words' => 'progress'])->assertSee('ProgressBar shows how far a repair is.');
    }

    public function test_nothing_is_searched_where_no_system_counts(): void
    {
        [, $agent] = $this->shop();

        $this->search($agent, ['words' => 'progress'])
            ->assertHasNoErrors()
            ->assertSee(__('artifacts.prompts.system.none'));
    }

    public function test_a_system_nobody_chose_stays_closed(): void
    {
        [, $agent, $id] = $this->shop();

        $this->search($agent, [
            'system' => $id,
            'words' => 'progress',
        ])
            ->assertHasErrors([__('core.policy.unavailable')]);
    }

    public function test_a_chosen_system_without_a_yes_gives_no_word_of_it(): void
    {
        [, $agent, $id] = $this->shop();

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));

        foreach ([['words' => 'progress'], ['system' => $id]] as $arguments) {
            $this->search($agent, $arguments)
                ->assertHasErrors([__('artifacts.refused.system_closed')])
                ->assertDontSee(['ProgressBar', 'spoke-progress', '#2f6cc9']);
        }
    }

    public function test_an_approved_system_that_counts_for_nothing_the_agent_does_stays_closed(): void
    {
        [$owner, $agent, $id] = $this->shop();
        $other = $this->systemOf($owner);

        $this->approveFor($owner, $id);
        $this->approveFor($owner, $other);

        $this->search($agent, [
            'system' => $id,
            'words' => 'progress',
        ])
            ->assertHasErrors([__('core.policy.unavailable')])
            ->assertDontSee('ProgressBar');
    }

    /**
     * A person, an agent and a system with components in two ways of naming a group, one of them in German.
     *
     * @param  array<string, string>  $files
     * @return array{Actor, Actor, string}
     */
    private function shop(array $files = []): array
    {
        $owner = $this->actingOwner();
        $agent = $this->agentActor();

        $id = $this->systemOf($owner, [
            'components/bundle.css' => '.spoke-button{color:var(--blue)}.spoke-progress{height:4px}.spoke-row{gap:8px}',
            'components/ProgressBar/README.md' => "ProgressBar shows how far a repair is.\n\n`src/ui/progress.tsx`",
            'components/ProgressBar/preview.html' => "<!-- @dsCard group=\"Components: Feedback\" -->\n"
                .'<div class="spoke-progress"></div>',
            'components/TableRow/README.md' => "TableRow is one row of a table, with a button at its end.\n\n"
                .'Components / Lists',
            'components/TableRow/preview.html' => '<div class="spoke-row"></div>',
            'components/Liste/README.md' => "Die Liste zeigt jeden Auftrag auf einer Zeile.\n\nComponents / Lists\n\n"
                .'Für den Fortschritt steht daneben ein Balken.',
            ...$files,
        ]);

        return [$owner, $agent, $id];
    }

    /**
     * Chooses the system for the journal and says yes to its rules.
     */
    private function approveFor(Actor $person, string $systemId): void
    {
        $this->asActor($person, function () use ($systemId): void {
            $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($systemId)));
            $this->dispatch(new ApproveDesignSystemRulesCommand($systemId, ApproveRulesData::new(1)));
        });
    }

    /**
     * @param  Actor  $actor
     * @param  array<string, string>  $arguments
     * @return TestResponse
     */
    private function search(Actor $actor, array $arguments): TestResponse
    {
        return $this->asActor($actor, static fn (): TestResponse => JournalServer::tool(
            SearchDesignSystemsTool::class,
            $arguments,
        ));
    }
}
