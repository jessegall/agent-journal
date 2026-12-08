<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Http\Resolvers\Text\RecordTextSource;
use App\Support\Data\RecordIdentity;
use App\Support\Data\TextSelection;
use App\Support\Resolver\AbstractResolver;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\RecordReadsData;
use Domain\Documents\Http\Requests\RecordPageRequest;

/**
 * The extra reads a record's page asked for in its request: a comment's place, a version's sections or a part of its
 * text. Each record type names its own record.
 *
 * @extends AbstractResolver<RecordReadsData>
 */
abstract class RecordReadsResolver extends AbstractResolver
{
    /**
     * Takes the request that names the reads, and the stores that answer them.
     */
    public function __construct(
        private readonly RecordPageRequest $page,
        private readonly CommentRepository $comments,
        private readonly RecordTextSource $text,
    ) {}

    protected function resolveValue(): RecordReadsData
    {
        $record = $this->record();
        $reads = [];

        foreach ($this->page->commentIdsToLocate() as $commentId) {
            $reads['commentLocation'] = $this->comments->location($record, $commentId);
        }

        foreach ($this->page->sectionsVersions() as $version) {
            $reads['textSections'] = $this->text->sections($record, $version, 0, $this->page->sectionsPageSize());
        }

        foreach ($this->page->textExcerptsByVersion() as $version => $selection) {
            $reads['textPart'] = $this->text->read($record, $version, TextSelection::from($selection));
        }

        return RecordReadsData::from($reads);
    }

    /**
     * The record the page shows.
     */
    abstract protected function record(): RecordIdentity;
}
