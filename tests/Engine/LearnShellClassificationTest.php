<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Events\ShellClassificationCreated;
use App\Engine\Shell\Lines\Enums\Action;
use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(LearnShellClassificationCommand::class)]
final class LearnShellClassificationTest extends EngineTestCase
{
    private const string SAMPLE_SHAPE = 'zork --fast <path>';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();
    }

    public function test_every_command_of_the_classified_shape_is_known_from_then_on(): void
    {
        $this->recordEvents();

        $this->classify('zork --fast build/out', [Action::Read, Action::Build]);

        $line = $this->app->make(ShellLineReader::class)->read('zork --fast src/main.zk');

        $this->assertTrue($line->isKnown);
        $this->assertSame([Action::Read, Action::Build], $line->actions);
        $this->assertRaised(ShellClassificationCreated::class);
    }

    public function test_a_second_classification_of_a_shape_replaces_the_first(): void
    {
        $this->classify('zork --fast build/out', [Action::Read]);
        $this->classify('zork --fast other/out', [Action::Write]);

        $this->assertDatabaseCount('shell_dynamic_learned_classifications', 1);

        $this->assertDatabaseHas('shell_dynamic_learned_classifications', [
            'shape' => self::SAMPLE_SHAPE,
            'actions' => 'write',
        ]);
    }

    public function test_a_rebuild_keeps_what_agents_classified(): void
    {
        $this->classify('zork --fast build/out', [Action::Read]);

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $this->assertDatabaseCount('shell_dynamic_learned_classifications', 1);
    }

    /**
     * Classifies a segment as the acting actor.
     *
     * @param  string  $segment
     * @param  list<Action>  $actions
     */
    private function classify(string $segment, array $actions): void
    {
        $data = LearnShellClassificationData::new($segment, $actions);

        $this->actor();

        $this->dispatch(new LearnShellClassificationCommand($data));
    }
}
