<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Mentions\Mention;
use Domain\Core\Inboxes\Mentions\MentionCandidate;
use Domain\Core\Inboxes\Mentions\MentionText;

/**
 * Recognises records of one model in a text by one of their columns.
 */
interface MentionMatch
{
    /**
     * The column the records are recognised by.
     *
     * @return literal-string
     */
    public function column(): string;

    /**
     * The records the text may name, for a closer look; none when no words in it can name one, so nothing is read.
     *
     * @param  ModelQuery<RootModel>  $records
     * @param  MentionText  $text
     * @param  list<string>  $words  what users call such a record, such as document and doc
     * @return Option<ModelQuery<RootModel>>
     */
    public function candidatesIn(ModelQuery $records, MentionText $text, array $words): Option;

    /**
     * Each group of words in the text that names the record.
     *
     * @param  MentionCandidate  $candidate
     * @param  MentionText  $text
     * @param  list<string>  $words  what users call such a record, such as document and doc
     * @return list<Mention>
     */
    public function mentionsOf(MentionCandidate $candidate, MentionText $text, array $words): array;
}
