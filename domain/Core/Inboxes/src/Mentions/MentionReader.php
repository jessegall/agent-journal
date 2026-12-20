<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Attributes\Mentionable;

/**
 * Reads which records a message names, of every model that says how it is mentioned.
 */
final readonly class MentionReader
{
    /**
     * The most records one message is linked to.
     */
    public const int RECORD_LIMIT = 20;

    public function __construct(private Journal $journal) {}

    /**
     * The records the message names, the surest first; words that could mean two records name neither.
     *
     * @param  string  $body
     * @return list<RecordReference>
     */
    public function recordsIn(string $body): array
    {
        $text = MentionText::fromMarkdown($body);
        $models = $this->journal->models()->withAttribute(Mentionable::class)->implementing(RootModel::class)->all();

        $mentionsByModel = array_map($this->mentionsOf(?, $text), $models);
        $mentions = array_merge(...$mentionsByModel);

        usort($mentions, Mention::compare(...));

        return self::clearRecordsOf($mentions);
    }

    /**
     * The mentions of the records of one model.
     *
     * @param  JournalClass<RootModel>  $model
     * @param  MentionText  $text
     * @return list<Mention>
     */
    private function mentionsOf(JournalClass $model, MentionText $text): array
    {
        $mentions = [];

        $mentionable = $model->attribute(Mentionable::class);

        foreach ($mentionable->matches() as $match) {
            array_push($mentions, ...$match->find($model->name::offeredQuery(), $text, $mentionable->words));
        }

        return $mentions;
    }

    /**
     * Each record once, after giving every word to the surest mention that holds it.
     *
     * @param  list<Mention>  $mentions  the surest first
     * @return list<RecordReference>
     */
    private static function clearRecordsOf(array $mentions): array
    {
        $records = [];
        $left = $mentions;

        while ($left !== [] && count($records) < self::RECORD_LIMIT) {
            $surest = array_shift($left);

            if (! array_any($left, $surest->isUnclearBeside(...))) {
                $records[$surest->record->toText()] = $surest->record;
            }

            $left = array_values(array_filter($left, $surest->isApartFrom(...)));
        }

        return array_values($records);
    }
}
