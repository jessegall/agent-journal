<?php

declare(strict_types=1);

namespace Tests\Engine\ShellClassifying;

use App\Engine\Shell\Classifying\Contracts;
use App\Engine\Shell\Classifying\Dtos\LineClassification;
use App\Engine\Shell\Classifying\EmbeddingClassifier;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\FallbackClassifier;
use App\Engine\Shell\Classifying\ShapeClassificationLoader;
use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Database\Seeders\ShapeClassificationSeeder;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\TimeLimits\TimeLimit;

#[EngineTest(FallbackClassifier::class)]
final class FallbackClassifierTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();
    }

    public function test_the_contract_is_the_fallback_classifier(): void
    {
        $this->assertInstanceOf(FallbackClassifier::class, $this->app->make(Contracts\CommandClassifier::class));
    }

    public function test_a_line_the_rules_know_keeps_the_rules_classification_without_any_stored_shape(): void
    {
        $classification = $this->classify('git status');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::VersionControl], $classification->actions());
    }

    public function test_a_shape_the_rules_do_not_know_takes_its_stored_label(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network]);

        $classification = $this->classify('pnpm audit --json');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::Network], $classification->actions());
    }

    public function test_a_stored_unlabelled_shape_takes_the_label_of_its_nearest_labelled_shape(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network]);
        $this->storeNearShape('pnpm audit --fix', 'pnpm audit --json', 0.97);

        $classification = $this->classify('pnpm audit --fix');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::Network], $classification->actions());
    }

    public function test_a_stored_unlabelled_shape_whose_nearest_labelled_shape_is_not_similar_enough_stays_unknown(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network]);
        $this->storeNearShape('pnpm publish', 'pnpm audit --json', 0.9);

        $classification = $this->classify('pnpm publish');

        $this->assertFalse($classification->isKnown());
        $this->assertSame([UnresolvedReason::UnknownSubcommand], $classification->segments[0]->unresolved);
    }

    public function test_a_shape_that_is_not_stored_keeps_the_rules_reason(): void
    {
        $classification = $this->classify('pnpm audit --json');

        $this->assertFalse($classification->isKnown());
        $this->assertSame([UnresolvedReason::UnknownSubcommand], $classification->segments[0]->unresolved);
    }

    public function test_a_program_that_is_not_written_out_is_never_guessed(): void
    {
        $this->storeShape('<dynamic>', [Action::Read]);

        $classification = $this->classify('"$TOOL" --version');

        $this->assertFalse($classification->isKnown());
        $this->assertSame([UnresolvedReason::UnresolvedExecutable], $classification->segments[0]->unresolved);
    }

    public function test_each_segment_falls_back_separately(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network]);

        $classification = $this->classify('pnpm audit --json && rm -rf build');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::Network], $classification->segments[0]->actions);
        $this->assertSame([Action::Delete], $classification->segments[1]->actions);
    }

    public function test_redirects_of_a_line_still_count_when_its_segments_fall_back(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network]);

        $classification = $this->classify('pnpm audit --json > report.json');

        $this->assertContains(Action::Write, $classification->actions());
    }

    #[TimeLimit(seconds: 60, reason: 'It loads the 44,000 shipped shapes.')]
    public function test_the_shipped_shapes_load_once_and_classify_their_segments(): void
    {
        $loader = $this->app->make(ShapeClassificationLoader::class);

        $loader->load();
        $loader->load();

        $lines = gzdecode((string) file_get_contents(resource_path(ShapeClassificationSeeder::FILE)));

        $shipped = substr_count((string) $lines, '
');

        $this->assertSame($shipped, DB::table('shell_dynamic_shape_classifications')->count());
        $this->assertSame(1, DB::table('shell_dynamic_loads')->count());

        $embeddings = $this->app->make(EmbeddingClassifier::class);
        $line = $this->app->make(ShellLineReader::class)->read('grep -n "TODO" docs/notes.md', ShellDialect::Bash);

        $this->assertSame([Action::Read], $embeddings->classify($line)->actions());
    }

    /**
     * The classification the bound classifier gives a line.
     */
    private function classify(string $source): LineClassification
    {
        $line = $this->app->make(ShellLineReader::class)->read($source, ShellDialect::Bash);

        return $this->app->make(Contracts\CommandClassifier::class)->classify($line);
    }

    /**
     * Stores a labelled shape, as the seeder or a learned answer would.
     *
     * @param  string  $shape
     * @param  list<Action>  $actions
     */
    private function storeShape(string $shape, array $actions): void
    {
        $values = implode(',', array_map(fn (Action $action) => $action->value, $actions));

        $this->insertShape(['shape' => $shape, 'actions' => $values]);
    }

    /**
     * Stores an unlabelled shape with its nearest labelled shape and how similar it is, as calibration finds them.
     */
    private function storeNearShape(string $shape, string $nearest, float $similarity): void
    {
        $this->insertShape(['shape' => $shape, 'nearest_shape' => $nearest, 'nearest_similarity' => $similarity]);
    }

    /**
     * Inserts a stored shape with these values.
     *
     * @param  array<string, mixed>  $values
     */
    private function insertShape(array $values): void
    {
        $program = explode(' ', $values['shape'])[0];

        $record = [
            'program' => $program,
            ...$values,
        ];

        DB::table('shell_dynamic_shape_classifications')->insert($record);
    }
}
