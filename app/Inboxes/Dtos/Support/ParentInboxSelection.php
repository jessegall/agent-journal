<?php

declare(strict_types=1);

namespace App\Inboxes\Dtos\Support;

use App\Agents\Models\Agent;
use App\Inboxes\Dtos\InboxMemberGroup;
use PhpOption\Option;

/**
 * The agent whose inbox with the agent that dispatched it a caller asks for.
 */
final readonly class ParentInboxSelection
{
    public function __construct(public Agent $agent) {}

    /**
     * The members of that inbox; none for an agent no other agent dispatched.
     *
     * @return Option<InboxMemberGroup>
     */
    public function members(): Option
    {
        return $this->agent->parent_inbox_members;
    }
}
