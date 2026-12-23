<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use Domain\Core\Inboxes\Contracts\MentionMatch;

/**
 * The records of one model a text may name by one of their columns, not read yet.
 */
final readonly class MentionSearch
{
    /**
     * @param  class-string<RootModel>  $model
     * @param  MentionMatch  $match
     * @param  ModelQuery<RootModel>  $candidates
     * @param  list<string>  $words  what users call such a record, such as document and doc
     */
    public function __construct(
        public string $model,
        public MentionMatch $match,
        public ModelQuery $candidates,
        public array $words,
    ) {}
}
