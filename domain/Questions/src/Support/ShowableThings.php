<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Journal;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Questions\Contracts\ShownRecordSource;
use Domain\Questions\Data\QuestionShowData;
use Domain\Questions\Data\ShownThingData;
use Domain\Questions\Exceptions\QuestionRefused;

/**
 * Turns the records named to be shown into what a version keeps, refusing those that cannot be shown.
 */
final readonly class ShowableThings
{
    public function __construct(private Journal $journal, private InboxesApi $inboxes) {}

    /**
     * The records, in the order named, each checked for what the actor may read; a file among them is kept for good.
     *
     * @param  list<QuestionShowData>  $shows
     * @param  Actor  $actor
     * @return list<ShownThingData>
     */
    public function of(array $shows, Actor $actor): array
    {
        if ($shows === []) {
            return [];
        }

        $sources = $this->sourcesByType();

        $things = array_map($this->thingOf(?, $actor, $sources), $shows);

        $this->keepFiles($things);

        return $things;
    }

    /**
     * The sources of the domains that are on, by the type each shows.
     *
     * @return array<string, ShownRecordSource>
     */
    public function sourcesByType(): array
    {
        $sources = [];

        foreach ($this->journal->extensions()->implementing(ShownRecordSource::class)->make() as $source) {
            $sources[$source->type()] = $source;
        }

        return $sources;
    }

    /**
     * Keeps the files that are shown, which would go after a day when nothing names them.
     *
     * @param  list<ShownThingData>  $things
     */
    private function keepFiles(array $things): void
    {
        $uploadIds = [];

        foreach ($things as $thing) {
            $reference = RecordReference::fromText($thing->record);

            if ($reference->type === 'upload') {
                $uploadIds[] = $reference->id;
            }
        }

        if ($uploadIds !== []) {
            $this->inboxes->keepUploads($uploadIds);
        }
    }

    /**
     * What a version keeps of one named record.
     *
     * @param  QuestionShowData  $show
     * @param  Actor  $actor
     * @param  array<string, ShownRecordSource>  $sources
     * @return ShownThingData
     */
    private function thingOf(QuestionShowData $show, Actor $actor, array $sources): ShownThingData
    {
        $reference = RecordReference::findInText($show->record)->getOrThrow(QuestionRefused::notARecord($show->record));
        $source = $sources[$reference->type] ?? throw QuestionRefused::notShowable($show->record);

        $shown = $source->shownTo($reference->id, $actor)->getOrThrow(QuestionRefused::unreadable($show->record));

        return new ShownThingData(
            $show->record,
            $show->name,
            $shown->type,
            $shown->width,
            $shown->height,
            $shown->revision,
        );
    }
}
