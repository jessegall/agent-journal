<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Attributes;

use Attribute;
use Domain\Core\Inboxes\Contracts\MentionMatch;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Core\Inboxes\Mentions\Matches\RecordId;

/**
 * Marks a model whose records are linked to each message that names them, by their id or by one of the columns given:
 * #[Mentionable(['task'], ['number' => ColumnMatch::Number, 'title' => ColumnMatch::CloseText])].
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Mentionable
{
    /**
     * @param  list<string>  $words  what users call such a record, such as document and doc
     * @param  array<literal-string, ColumnMatch>  $columns  how a record is recognised by each of its columns
     */
    public function __construct(public array $words, private array $columns) {}

    /**
     * What finds the records a text names.
     *
     * @return list<MentionMatch>
     */
    public function matches(): array
    {
        $matches = [new RecordId('id')];

        foreach ($this->columns as $column => $match) {
            $matches[] = $match->on($column);
        }

        return $matches;
    }
}
