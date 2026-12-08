<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Chat\Models\Chat;
use Illuminate\Support\Collection;
use Domain\Chat\Resolvers\ChatResolver;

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

        #[Many, Scoped(ChatResolver::WITH_QUESTION_ENTRIES, 'ids')]
        private readonly ChatResolver $chats,

    ) {}

    /**
     * The resolver of these chats with their question entries.
     *
     * @param  list<string>  $ids
     */
    public static function among(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Chat>
     */
    protected function resolveValue(): Collection
    {
        return $this->chats->resolve();
    }
}
