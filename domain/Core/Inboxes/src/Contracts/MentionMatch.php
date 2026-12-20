<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use Domain\Core\Inboxes\Mentions\Mention;
use Domain\Core\Inboxes\Mentions\MentionText;

/**
 * Recognises records of one model in a text by one of their columns.
 */
interface MentionMatch
{
    /**
     * Each group of words in the text that names one of the records.
     *
     * @param  ModelQuery<RootModel>  $records
     * @param  MentionText  $text
     * @param  list<string>  $words  what users call such a record, such as document and doc
     * @return list<Mention>
     */
    public function find(ModelQuery $records, MentionText $text, array $words): array;
}
