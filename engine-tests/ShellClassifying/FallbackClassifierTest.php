<?php

declare(strict_types=1);

namespace EngineTests\ShellClassifying;

use App\Engine\Shell\Classifying\Contracts;
use App\Engine\Shell\Classifying\Dtos\LineClassification;
use App\Engine\Shell\Classifying\EmbeddingClassifier;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\FallbackClassifier;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Database\Seeders\ShapeEmbeddingSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[EngineTest(FallbackClassifier::class)]
final class FallbackClassifierTest extends EngineTestCase
{
    private const int DIMENSIONS = 256;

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
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network], $this->vectorAlong(0));

        $classification = $this->classify('pnpm audit --json');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::Network], $classification->actions());
    }

    public function test_a_stored_unlabelled_shape_takes_the_label_of_its_nearest_labelled_shape(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network], $this->vectorAlong(0));
        $this->storeShape('pnpm audit --fix', null, $this->vectorNear(0));

        $classification = $this->classify('pnpm audit --fix');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::Network], $classification->actions());
    }

    public function test_a_stored_unlabelled_shape_with_no_similar_labelled_shape_stays_unknown(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network], $this->vectorAlong(0));
        $this->storeShape('pnpm publish', null, $this->vectorAlong(1));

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
        $this->storeShape('<dynamic>', [Action::Read], $this->vectorAlong(0));

        $classification = $this->classify('"$TOOL" --version');

        $this->assertFalse($classification->isKnown());
        $this->assertSame([UnresolvedReason::UnresolvedExecutable], $classification->segments[0]->unresolved);
    }

    public function test_each_segment_falls_back_separately(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network], $this->vectorAlong(0));

        $classification = $this->classify('pnpm audit --json && rm -rf build');

        $this->assertTrue($classification->isKnown());
        $this->assertSame([Action::Read, Action::Network], $classification->segments[0]->actions);
        $this->assertSame([Action::Delete], $classification->segments[1]->actions);
    }

    public function test_redirects_of_a_line_still_count_when_its_segments_fall_back(): void
    {
        $this->storeShape('pnpm audit --json', [Action::Read, Action::Network], $this->vectorAlong(0));

        $classification = $this->classify('pnpm audit --json > report.json');

        $this->assertContains(Action::Write, $classification->actions());
    }

    public function test_the_shipped_shapes_are_seeded_once_however_often_the_seeder_runs(): void
    {
        $this->seed(ShapeEmbeddingSeeder::class);
        $this->seed(ShapeEmbeddingSeeder::class);

        $shipped = count(json_decode((string) file_get_contents(resource_path('shell/shape-embeddings.json')), true));

        $this->assertSame($shipped, DB::table('shell_dynamic_shape_embeddings')->count());
    }

    public function test_a_shipped_shape_classifies_a_segment_of_the_same_shape(): void
    {
        $this->seed(ShapeEmbeddingSeeder::class);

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
     * Stores a shape with its label and vector, as the seeder or a learned answer would.
     *
     * @param  list<Action>|null  $actions
     * @param  list<float>  $vector
     */
    private function storeShape(string $shape, array|null $actions, array $vector): void
    {
        $values = $actions === null ? null : json_encode(array_map(fn (Action $action) => $action->value, $actions));
        $program = explode(' ', $shape)[0];

        DB::statement(
            'insert into shell_dynamic_shape_embeddings (id, shape, program, actions, vector, created_at, updated_at) values (?, ?, ?, ?::jsonb, ?::real[], now(), now())',
            [(string) Str::ulid(), $shape, $program, $values, '{'.implode(',', $vector).'}'],
        );
    }

    /**
     * A vector of length one along one dimension.
     *
     * @return list<float>
     */
    private function vectorAlong(int $dimension): array
    {
        $vector = array_fill(0, self::DIMENSIONS, 0.0);
        $vector[$dimension] = 1.0;

        return $vector;
    }

    /**
     * A vector of length one, nearly along one dimension: its similarity to that dimension is above 0.99.
     *
     * @return list<float>
     */
    private function vectorNear(int $dimension): array
    {
        $vector = $this->vectorAlong($dimension);
        $vector[$dimension] = 0.995;
        $vector[$dimension + 1] = sqrt(1 - 0.995 ** 2);

        return $vector;
    }
}
