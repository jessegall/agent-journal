<?php

declare(strict_types=1);

namespace App\Http\Spotlight;

use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchedMoment;
use App\Engine\Search\Enums\SearchMatching;
use App\Http\Spotlight\Dto\SearchFilters;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Reads the words and filters the search box sends with its request.
 */
final readonly class SearchFilterReader
{
    /**
     * The writer that stands for every person.
     */
    private const string ANY_PERSON = 'person';

    /**
     * The writer that stands for every writer that is no person.
     */
    private const string ANY_AGENT = 'agent';

    public function __construct(private Request $request, private UserReader $users) {}

    /**
     * The words and filters of the request; a filter it cannot read is left out.
     */
    public function read(): SearchFilters
    {
        $matching = SearchMatching::tryFrom($this->textOf('match')) ?? SearchMatching::Phrase;
        $in = Option::fromValue($this->textOf('in'))->flatMap(RecordReference::findInText(...));
        $writer = Option::fromValue($this->textOf('from'));

        return new SearchFilters(
            $this->textOf('search'),
            $matching,
            $in,
            writerIds: $writer->flatMap($this->writerIdsOf(...)),
            leftOutWriterIds: $writer->flatMap($this->leftOutWriterIdsOf(...)),
            after: $this->momentOf('after'),
            before: $this->momentOf('before'),
        );
    }

    /**
     * The first moment of the after and the last of the before, as a day or a time; none without it.
     *
     * @param  string  $name
     * @return Option<CarbonImmutable>
     */
    private function momentOf(string $name): Option
    {
        $moment = SearchedMoment::read($this->textOf($name));

        return $moment->map(static fn (SearchedMoment $read): CarbonImmutable => $name === 'after'
            ? $read->first
            : $read->last);
    }

    /**
     * The actors a writer stands for: all of the people, or the one; none for every agent.
     *
     * @param  string  $writer
     * @return Option<list<string>>
     */
    private function writerIdsOf(string $writer): Option
    {
        if ($writer === self::ANY_AGENT) {
            return new None();
        }

        if ($writer === self::ANY_PERSON) {
            return new Some($this->users->ids());
        }

        return new Some([$writer]);
    }

    /**
     * The actors left out for the writer: all of the people for every agent.
     *
     * @param  string  $writer
     * @return Option<list<string>>
     */
    private function leftOutWriterIdsOf(string $writer): Option
    {
        if ($writer !== self::ANY_AGENT) {
            return new None();
        }

        return new Some($this->users->ids());
    }

    /**
     * The text the request sends under the name, without the spaces around it.
     */
    private function textOf(string $name): string
    {
        return $this->request->string($name)->trim()->toString();
    }
}
