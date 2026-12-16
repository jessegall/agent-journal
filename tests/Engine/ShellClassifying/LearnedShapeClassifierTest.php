<?php

declare(strict_types=1);

namespace Tests\Engine\ShellClassifying;

use App\Engine\Shell\Classifying\Contracts;
use App\Engine\Shell\Classifying\Dto\LineClassification;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\LearnedShapeClassifier;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Override;

#[EngineTest(LearnedShapeClassifier::class)]
final class LearnedShapeClassifierTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $this->actor();
    }

    public function test_the_contract_is_the_learned_shape_classifier(): void
    {
        $this->assertInstanceOf(LearnedShapeClassifier::class, $this->app->make(Contracts\CommandClassifier::class));
    }

    public function test_a_line_the_rules_know_keeps_the_rules_classification(): void
    {
        $classification = $this->classify('git status');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::VersionControl], $classification->actions());
    }

    public function test_a_shape_the_rules_do_not_know_takes_what_an_agent_gave_for_it(): void
    {
        $this->learn('pnpm audit --json', [Action::Read, Action::Network]);

        $classification = $this->classify('pnpm audit --json');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::Network], $classification->actions());
    }

    public function test_a_shape_no_agent_gave_keeps_the_rules_reason(): void
    {
        $classification = $this->classify('pnpm audit --json');

        $this->assertFalse($classification->isKnown());
        $this->assertSame([UnresolvedReason::UnknownSubcommand], $classification->segments[0]->unresolved);
    }

    public function test_a_program_that_is_not_written_out_is_never_guessed(): void
    {
        $classification = $this->classify('"$TOOL" --version');

        $this->assertFalse($classification->isKnown());
        $this->assertSame([UnresolvedReason::UnresolvedExecutable], $classification->segments[0]->unresolved);
    }

    public function test_each_segment_is_looked_up_apart(): void
    {
        $this->learn('pnpm audit --json', [Action::Read, Action::Network]);

        $classification = $this->classify('pnpm audit --json && rm -rf build');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::Network], $classification->segments[0]->actions);
        $this->assertSame([Action::Delete], $classification->segments[1]->actions);
    }

    public function test_redirects_of_a_line_still_count_when_a_segment_was_learned(): void
    {
        $this->learn('pnpm audit --json', [Action::Read, Action::Network]);

        $classification = $this->classify('pnpm audit --json > report.json');

        $this->assertContains(Action::Write, $classification->actions());
    }

    /**
     * Gives the actions for the segment's shape as the acting actor.
     *
     * @param  string  $segment
     * @param  list<Action>  $actions
     */
    private function learn(string $segment, array $actions): void
    {
        $this->dispatch(new LearnShellClassificationCommand(LearnShellClassificationData::from([
            'segment' => $segment,
            'actions' => $actions,
        ])));
    }

    /**
     * How the classifier reads the line.
     */
    private function classify(string $line): LineClassification
    {
        $read = $this->app->make(ShellLineReader::class)->read($line, ShellDialect::Bash);

        return $this->app->make(Contracts\CommandClassifier::class)->classify($read);
    }
}
