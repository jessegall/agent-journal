<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Spotlight\Data\SearchChatData;

/**
 * Gives the chats a search can look inside, and where a found message opens.
 */
interface SearchedChatSource
{
    /**
     * The chats the viewer may read whose name or agent holds the words, the open one first, then the one written in last.
     *
     * @param  int  $most
     * @param  Option<string>  $words
     * @return list<SearchChatData>
     */
    public function chats(int $most, Option $words = new None()): array;

    /**
     * The chat of each of these agents the viewer may read, by the id of its actor.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function chatNamesOf(array $actorIds): array;

    /**
     * The address that opens the message in its chat; none for a record that is no chat.
     *
     * @param  RecordReference  $record
     * @param  string  $messageId
     * @return Option<string>
     */
    public function messageAddressOf(RecordReference $record, string $messageId): Option;
}
