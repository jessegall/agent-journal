<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Records\Reads\Contracts\TextRepository;
use App\Support\Data\RecordIdentity;
use App\Support\Data\TextSelection;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\RecordReadsData;
use Domain\Documents\Http\Requests\RecordPageRequest;

/**
 * Reads what a record page asked for beside the record, from its query: a comment's location, a version's sections
 * or a part of its lines. A page that asks for none reads none.
 */
final readonly class RecordPageQuery
{
    public function __construct(
        private RecordPageRequest $request,
        private CommentRepository $comments,
        private TextRepository $text,
    ) {}

    public function of(RecordIdentity $record): RecordReadsData
    {
        $reads = [];

        foreach ($this->request->commentIdsToLocate() as $commentId) {
            $reads['commentLocation'] = $this->comments->location($record, $commentId);
        }

        foreach ($this->request->sectionsVersions() as $version) {
            $reads['textSections'] = $this->text->sections($record, $version, 0, $this->request->sectionsPageSize());
        }

        foreach ($this->request->textPartsByVersion() as $version => $selection) {
            $reads['textPart'] = $this->text->read($record, $version, TextSelection::from($selection));
        }

        return RecordReadsData::from($reads);
    }
}
