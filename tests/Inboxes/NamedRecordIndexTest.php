<?php

declare(strict_types=1);

namespace Tests\Inboxes;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Domains\RootModel;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Mentions\Matches\CloseText;
use Domain\Core\Inboxes\Mentions\Matches\ExactText;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * Goes over every record a message can name by its name, whose names a long text is searched for.
 */
#[WalkerTest]
final class NamedRecordIndexTest extends EngineTestCase
{
    public function test_the_first_word_of_every_name_a_message_can_hold_is_indexed(): void
    {
        $models = $this->app->make(Journal::class)->models()
            ->withAttribute(Mentionable::class)
            ->implementing(RootModel::class)
            ->all();

        $missing = array_filter($models, self::hasUnindexedName(...));

        $this->assertGreaterThan(10, count($models));
        $this->assertSame([], array_map(static fn (JournalClass $model): string => $model->name, $missing));
    }

    /**
     * Whether a message names the record by a text without an index on its first word.
     *
     * @param  JournalClass<RootModel>  $model
     * @return bool
     */
    private static function hasUnindexedName(JournalClass $model): bool
    {
        $table = new $model->name()->getTable();
        $hasName = array_any(
            $model->attribute(Mentionable::class)->matches(),
            static fn (object $match): bool => $match instanceof CloseText || $match instanceof ExactText,
        );

        return $hasName && ! Schema::hasIndex($table, "{$table}_first_word_index");
    }
}
