<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

/**
 * The ids of a chat's members, and of those of them who are users.
 */
final readonly class ChatMembers
{
    /**
     * @param  list<string>  $actors
     * @param  list<string>  $users
     */
    public function __construct(
        public array $actors,
        public array $users,
    ) {}
}
