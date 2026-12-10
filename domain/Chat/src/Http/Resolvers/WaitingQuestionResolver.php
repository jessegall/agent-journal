<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Deprecated\Records\Dtos\Support\RecordPageSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Paged;
use App\Deprecated\Support\Resolver\RecordPage;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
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

        #[Paged]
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
        $page = $this->questions->unansweredNewestFirst()->resolve();

        return collect($page->items());
    }
}
