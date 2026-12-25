<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a GraphQL request may read of one type of GitHub's records.
 */
final class GraphqlType extends JournalDto
{
    /**
     * @param  list<string>  $values  the fields that give a plain value
     * @param  array<string, string>  $links  the fields that lead on, each with the type it leads to
     * @param  array<string, string>  $narrowed  what the type becomes for records of the type GitHub names so
     * @param  array<string, string>  $replaced  the texts of another repository, each with the field that is read instead
     */
    public function __construct(
        public readonly array $values = [],
        public readonly array $links = [],
        public readonly array $narrowed = [],
        public readonly array $replaced = [],
    ) {}
}
