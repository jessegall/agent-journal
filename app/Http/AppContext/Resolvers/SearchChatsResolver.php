<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Spotlight\Contracts\SearchedChatSource;
use App\Http\Spotlight\Data\SearchChatData;
use Illuminate\Http\Request;
use Override;

/**
 * The chats a search can look inside, those holding the words typed in the list when there are any.
 *
 * @implements PageResolver<list<SearchChatData>>
 */
final readonly class SearchChatsResolver implements PageResolver
{
    /**
     * The most chats the list offers.
     */
    private const int CHAT_MAXIMUM = 20;

    public function __construct(private Request $request, private Journal $journal) {}

    /**
     * The chats of the running domains, the open one first.
     *
     * @return list<SearchChatData>
     */
    #[Override]
    public function resolve(): array
    {
        $words = Option::fromValue($this->request->string('chatWords')->trim()->toString());
        $chats = [];

        foreach ($this->journal->extensions()->implementing(SearchedChatSource::class)->make() as $source) {
            array_push($chats, ...$source->chats(self::CHAT_MAXIMUM, $words));
        }

        return array_slice($chats, 0, self::CHAT_MAXIMUM);
    }
}
