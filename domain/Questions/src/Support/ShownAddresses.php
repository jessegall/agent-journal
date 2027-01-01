<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Questions\Contracts\RevisionedShownSource;
use Domain\Questions\Contracts\ShownRecordSource;
use Domain\Questions\Data\ShownThingData;
use Domain\Questions\Models\Question;

/**
 * Looks up which of the records questions show are still there, one read for each type of record.
 */
final readonly class ShownAddresses
{
    public function __construct(private ShowableThings $things) {}

    /**
     * The page of each record that is still there, at the version shown, by its key; none as the page of a file.
     *
     * @param  list<Question>  $questions
     * @return array<string, Option<string>>
     */
    public function of(array $questions): array
    {
        $things = [];
        $ids = [];

        foreach ($questions as $question) {
            foreach ($question->everythingShown() as $thing) {
                $reference = RecordReference::fromText($thing->record);

                $things[$thing->key()] = $thing;

                $ids[$reference->type][] = $reference->id;
            }
        }

        if ($ids === []) {
            return [];
        }

        $sources = $this->things->sourcesByType();
        $pages = [];

        foreach (array_intersect_key($ids, $sources) as $type => $idsOfType) {
            foreach ($sources[$type]->addressesOf(array_values(array_unique($idsOfType))) as $id => $page) {
                $pages["{$type}:{$id}"] = $page;
            }
        }

        $addresses = [];

        foreach ($things as $key => $thing) {
            if (array_key_exists($thing->record, $pages)) {
                $addresses[$key] = $this->atRevision($thing, $sources, $pages[$thing->record]);
            }
        }

        return $addresses;
    }

    /**
     * The page of the version shown, or the page given for a record that keeps none.
     *
     * @param  ShownThingData  $thing
     * @param  array<string, ShownRecordSource>  $sources
     * @param  Option<string>  $page
     * @return Option<string>
     */
    private function atRevision(ShownThingData $thing, array $sources, Option $page = new None()): Option
    {
        $reference = RecordReference::fromText($thing->record);
        $source = $sources[$reference->type];

        if (! $source instanceof RevisionedShownSource) {
            return $page;
        }

        return $thing->revision
            ->map($source->revisionAddress($reference->id, ?))
            ->orElse($page);
    }
}
