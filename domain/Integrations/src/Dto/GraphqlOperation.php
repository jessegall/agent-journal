<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * The one query or change a GraphQL request makes.
 */
final class GraphqlOperation extends JournalDto
{
    /**
     * @param  bool  $isChange  whether it changes something at GitHub, and does not only read
     * @param  list<GraphqlSelection>  $selections
     */
    public function __construct(public readonly bool $isChange, public readonly array $selections) {}
}
