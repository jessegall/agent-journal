<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Dto\FoundText;
use App\Engine\Search\Dto\SearchPart;
use App\Engine\Search\Dto\SearchTerms;
use App\Engine\Search\Dto\SearchWriting;
use App\Engine\Search\Enums\SearchMatching;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Http\AppContext\SearchResultData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Spotlight\Contracts\SearchedChatSource;
use App\Http\Spotlight\Contracts\WriterMarkSource;
use App\Http\Spotlight\Data\SearchFoundData;
use App\Http\Spotlight\Data\SearchOfferData;
use App\Http\Spotlight\Data\SearchPersonData;
use App\Http\Spotlight\Data\SpotlightSearchData;
use App\Http\Spotlight\Dto\SearchFilters;
use App\Http\Spotlight\Enums\SearchOffer;
use App\Http\Spotlight\SearchFilterReader;
use App\Http\Support\PageVisibilityReader;
use App\Http\Support\RecordNumberWriter;
use App\Http\Support\SafeMarkdown;
use Illuminate\Http\Request;
use Override;

/**
 * What the search box shows for the words and filters of the request.
 *
 * @implements PageResolver<SpotlightSearchData>
 */
final readonly class SpotlightSearchResolver implements PageResolver
{
    /**
     * The most records that are named by the words.
     */
    private const int LINE_LIMIT = 20;

    /**
     * How many texts show before more is read by scrolling.
     */
    private const int SHOWN_DEFAULT = 20;

    /**
     * The most texts that can be read by scrolling.
     */
    private const int SHOWN_MAXIMUM = 300;

    /**
     * The most results that are counted; more show as this number and more.
     */
    private const int COUNT_MAXIMUM = 50;

    public function __construct(
        private Request $request,
        private SearchFilterReader $filters,
        private Search $search,
        private CurrentActor $current,
        private PageVisibilityReader $visibility,
        private ActorNameReader $names,
        private RecordNumberWriter $numbers,
        private Journal $journal,
    ) {}

    /**
     * The results of the words in the request, none when there are no words.
     */
    #[Override]
    public function resolve(): SpotlightSearchData
    {
        $filters = $this->filters->read();
        $shown = min(self::SHOWN_MAXIMUM, max(1, $this->request->integer('shown', self::SHOWN_DEFAULT)));
        [$lines, $texts] = $this->foundFor($filters, max($shown, self::COUNT_MAXIMUM) + 1);
        $count = count($lines) + count($texts);

        return SpotlightSearchData::from([
            'lines' => array_values(SearchResultData::collect($lines)),
            'found' => $this->rowsOf(array_slice($texts, 0, $shown), $filters),
            'count' => min($count, self::COUNT_MAXIMUM),
            'isCountCapped' => $count > self::COUNT_MAXIMUM,
            'hasMore' => count($texts) > $shown && $shown < self::SHOWN_MAXIMUM,
            'offers' => $count === 0 ? $this->offersFor($filters) : [],
        ]);
    }

    /**
     * The records the words name and the texts that hold them, of those the viewer sees, with at most that many texts.
     *
     * @param  SearchFilters  $filters
     * @param  int  $most
     * @return array{list<SearchHit>, list<FoundText>}
     */
    private function foundFor(SearchFilters $filters, int $most): array
    {
        $query = $filters->query($this->current->acting(), self::LINE_LIMIT);
        $found = $this->search->findByWords($query, $most);
        $viewer = $this->current->actor();

        $isSeen = fn (SearchHit $hit): bool => $this->visibility->seesAddress($viewer, $hit->address);

        return [
            array_values(array_filter($found->named, $isSeen)),
            array_values(array_filter($found->texts, static fn (FoundText $text): bool => $isSeen($text->record))),
        ];
    }

    /**
     * The changes of the filters that find something, with how much each finds.
     *
     * @param  SearchFilters  $filters
     * @return list<SearchOfferData>
     */
    private function offersFor(SearchFilters $filters): array
    {
        if (Option::fromValue($filters->words)->isEmpty() || ! $filters->isNarrowed() && ! $this->isLooseable($filters)) {
            return [];
        }

        $offers = [];

        foreach ($this->changesOf($filters) as $type => $changed) {
            [$lines, $texts] = $this->foundFor($changed, self::COUNT_MAXIMUM + 1);
            $count = count($lines) + count($texts);

            if ($count > 0) {
                $offers[] = new SearchOfferData(
                    SearchOffer::from($type),
                    min($count, self::COUNT_MAXIMUM),
                    $count > self::COUNT_MAXIMUM,
                );
            }
        }

        return $offers;
    }

    /**
     * The looser filters that can be offered, by the type of the offer.
     *
     * @param  SearchFilters  $filters
     * @return array<string, SearchFilters>
     */
    private function changesOf(SearchFilters $filters): array
    {
        $changes = [];

        if ($this->isLooseable($filters)) {
            if ($filters->matching->is(SearchMatching::Phrase)) {
                $changes[SearchOffer::AllWords->value] = $filters->matchedAs(SearchMatching::All);
            }

            if ($filters->matching->is(SearchMatching::All)) {
                $changes[SearchOffer::AnyWord->value] = $filters->matchedAs(SearchMatching::Any);
            }
        }

        if ($filters->isDated()) {
            $changes[SearchOffer::WithoutDate->value] = $filters->withoutDate();
        }

        if ($filters->isNarrowedBesideDate()) {
            $changes[SearchOffer::Cleared->value] = $filters->cleared();
        }

        return $changes;
    }

    /**
     * Whether matching the words apart can find more: there are several words to look for.
     */
    private function isLooseable(SearchFilters $filters): bool
    {
        return count(new SearchTerms($filters->words, SearchMatching::All)->sought()) > 1;
    }

    /**
     * The texts as rows, with who wrote each and where a message opens.
     *
     * @param  list<FoundText>  $texts
     * @param  SearchFilters  $filters
     * @return list<SearchFoundData>
     */
    private function rowsOf(array $texts, SearchFilters $filters): array
    {
        $writerIds = [];

        foreach ($texts as $text) {
            foreach (self::writerIdOf($text) as $writerId) {
                $writerIds[$writerId] = $writerId;
            }
        }

        $writers = $this->writersOf(array_values($writerIds));
        $words = new SearchTerms($filters->words, $filters->matching)->sought();
        $chats = $this->chatSources();

        return array_map(
            $this->rowOf(
                ?,
                ?,
                $words,
                $writers,
                $chats,
            ),
            $texts,
            $this->sentencesOf($texts),
        );
    }

    /**
     * The row of one text.
     *
     * @param  FoundText  $text
     * @param  string  $sentence
     * @param  list<string>  $words
     * @param  array<string, SearchPersonData>  $writers  by actor id
     * @param  list<SearchedChatSource>  $chats
     * @return SearchFoundData
     */
    private function rowOf(FoundText $text, string $sentence, array $words, array $writers, array $chats): SearchFoundData
    {
        $hit = $text->record;
        $match = $text->match;

        $part = $match->part->map(static fn (SearchPart $part): string => $part->id)->getOrElse($match->attribute);

        return new SearchFoundData(
            key: "{$hit->record->toText()}:{$part}",
            address: $this->addressOf($text, $chats),
            place: SafeMarkdown::plainTextOf($hit->title),
            placeIcon: $hit->foundAs->map(static fn (FoundAs $found) => $found->icon),
            writer: self::writerIdOf($text)->flatMap(Option::fromArraysValue($writers, ?)),
            writtenAt: $match->writing->map(static fn (SearchWriting $writing): string => $writing->writtenAt->toIso8601String()),
            sentence: $sentence,
            words: $words,
            contextMenu: new Some(RecordMenu::referenceTo($hit->record)),
        );
    }

    /**
     * The actor who wrote the text; none when its record says no writer.
     *
     * @param  FoundText  $text
     * @return Option<string>
     */
    private static function writerIdOf(FoundText $text): Option
    {
        return $text->match->writing->flatMap(static fn (SearchWriting $writing): Option => $writing->writerId);
    }

    /**
     * Where a row opens: at the message for one in a chat, else at its record.
     *
     * @param  FoundText  $text
     * @param  list<SearchedChatSource>  $chats
     * @return string
     */
    private function addressOf(FoundText $text, array $chats): string
    {
        $record = $text->record->record;

        foreach ($text->match->part as $part) {
            foreach ($chats as $source) {
                foreach ($source->messageAddressOf($record, $part->id) as $address) {
                    return $address;
                }
            }
        }

        return $text->record->address;
    }

    /**
     * The names of the writers, with the driver's mark of the agents among them.
     *
     * @param  list<string>  $writerIds
     * @return array<string, SearchPersonData>
     */
    private function writersOf(array $writerIds): array
    {
        $names = $this->names->namesOrGone($writerIds);
        $marks = [];

        foreach ($this->journal->extensions()->implementing(WriterMarkSource::class)->make() as $source) {
            $marks += $source->marksOf($writerIds);
        }

        $writers = [];

        foreach ($names as $writerId => $name) {
            $writers[$writerId] = new SearchPersonData($name, Option::fromArraysValue($marks, $writerId));
        }

        return $writers;
    }

    /**
     * The sentence of each text as a reader sees it: without Markdown, each record by its number.
     *
     * @param  list<FoundText>  $texts
     * @return list<string>
     */
    private function sentencesOf(array $texts): array
    {
        $lines = array_map(static fn (FoundText $text): string => $text->match->line, $texts);

        return array_map(SafeMarkdown::plainTextOf(...), array_values($this->numbers->textsOf($lines)));
    }

    /**
     * The sources of chats and message addresses of the running domains.
     *
     * @return list<SearchedChatSource>
     */
    private function chatSources(): array
    {
        return $this->journal->extensions()->implementing(SearchedChatSource::class)->make();
    }
}
