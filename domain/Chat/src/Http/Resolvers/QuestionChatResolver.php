<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Deprecated\Records\Dtos\Support\RecordIdSelection;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Illuminate\Support\Collection;

/**
 * The chats among these, each with its question entries.
 *
 * @extends AbstractResolver<Collection<int, Chat>>
 */
final class QuestionChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ChatResolver $chats,

        // ----------[ Dependencies ]----------

        private readonly RecordIdSelection $page,

    ) {}

    /**
     * The resolver of these chats with their question entries.
     *
     * @param  string|list<string>  ...$ids
     */
    public static function among(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        $selection = new RecordIdSelection($flatIds);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Chat>
     */
    protected function resolveValue(): Collection
    {
        return $this->chats->withQuestionEntries($this->page->ids)->resolve();
    }
}
