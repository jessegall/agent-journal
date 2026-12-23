<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Illuminate\Database\Query\Builder;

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

        $searches = array_merge(...array_map(self::searchesOf(?, $text), $models));
        $mentions = self::mentionsFoundBy($searches, $text);

        usort($mentions, Mention::compare(...));

        return self::clearRecordsOf($mentions);
    }

    /**
     * The searches for the records of one model; none for a column no words of the text can name one by.
     *
     * @param  JournalClass<RootModel>  $model
     * @param  MentionText  $text
     * @return list<MentionSearch>
     */
    private static function searchesOf(JournalClass $model, MentionText $text): array
    {
        $searches = [];
        $mentionable = $model->attribute(Mentionable::class);

        foreach ($mentionable->matches() as $match) {
            foreach ($match->candidatesIn($model->name::offeredQuery(), $text, $mentionable->words) as $candidates) {
                $searches[] = new MentionSearch($model->name, $match, $candidates, $mentionable->words);
            }
        }

        return $searches;
    }

    /**
     * The mentions the searches find, all read in one query; without a search nothing is read.
     *
     * @param  list<MentionSearch>  $searches
     * @param  MentionText  $text
     * @return list<Mention>
     */
    private static function mentionsFoundBy(array $searches, MentionText $text): array
    {
        if ($searches === []) {
            return [];
        }

        $queries = array_map(
            static fn (MentionSearch $search, int $index): Builder => $search->candidates->labelledTextsOf(
                $search->match->column(),
                (string) $index,
            ),
            $searches,
            array_keys($searches),
        );

        $all = array_shift($queries);

        foreach ($queries as $query) {
            $all->unionAll($query);
        }

        $mentions = [];

        foreach ($all->get() as $found) {
            $search = $searches[(int) $found->label];
            $candidate = new MentionCandidate(RecordReference::to($search->model, $found->id), (string) $found->text);

            array_push($mentions, ...$search->match->mentionsOf($candidate, $text, $search->words));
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
