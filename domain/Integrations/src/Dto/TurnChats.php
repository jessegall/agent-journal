<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

/**
 * The chats the turn of an agent counts for: those whose accounts it may use, and those that reached it later, which
 * each have to allow an account as well.
 */
final readonly class TurnChats
{
    /**
     * @param  list<string>  $offeringIds
     * @param  list<string>  $limitingIds
     */
    public function __construct(public array $offeringIds, public array $limitingIds = []) {}
}
