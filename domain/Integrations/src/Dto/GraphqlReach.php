<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Git\RepositoryAddress;

/**
 * What a GraphQL request reaches at GitHub.
 */
final class GraphqlReach extends JournalDto
{
    /**
     * @param  list<RepositoryAddress>  $repositories  those it names
     * @param  list<string>  $recordIds  the ids of records that have to stand in an allowed repository
     * @param  list<string>  $userIds  the ids of users, bots and teams
     * @param  list<string>  $branchOwners  who it names as the owner of a branch
     * @param  array<int, string>  $rewrites  what is written instead of a token before the request goes on
     * @param  list<string>  $headIds  the pull requests whose own branch is changed, wherever that stands
     */
    public function __construct(
        public readonly array $repositories,
        public readonly array $recordIds,
        public readonly array $userIds,
        public readonly array $branchOwners,
        public readonly array $rewrites,
        public readonly array $headIds = [],
    ) {}
}
