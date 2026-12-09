<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Records\Dtos\Support\RecordPageSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The newest questions still waiting for an answer, at most this many.
 *
 * @extends AbstractResolver<Collection<int, Question>>
 */
final class WaitingQuestionResolver extends AbstractResolver
{
    /**
     * @param  QuestionResolver<LengthAwarePaginator<int, Question>>  $questions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(QuestionResolver::UNANSWERED_NEWEST_FIRST, new PageScope('page'))]
        private readonly QuestionResolver $questions,

    ) {}

    /**
     * The resolver of the newest waiting questions, at most the limit.
     */
    public static function newest(int $limit): self
    {
        $page = new RecordPage(1, $limit);
        $selection = new RecordPageSelection($page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Question>
     */
    protected function resolveValue(): Collection
    {
        $page = $this->questions->resolve();

        return collect($page->items());
    }
}
