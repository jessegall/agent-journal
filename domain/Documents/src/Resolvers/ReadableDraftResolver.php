<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Agents\Enums\AccessType;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Dtos\RetainedDraftView;
use Domain\Documents\Dtos\Support\DraftSelection;
use Domain\Documents\Models\RetainedDraft;
use Illuminate\Contracts\Auth\Access\Gate;
use PhpOption\Option;

/**
 * The retained draft of this id as recovery reads it, when the caller may read it; none when there is no such draft
 * or the caller may not read it.
 *
 * @extends AbstractResolver<Option<RetainedDraftView>>
 */
final class ReadableDraftResolver extends AbstractResolver
{
    /**
     * @param  RetainedDraftResolver<Option<RetainedDraft>>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind, Scoped(RetainedDraftResolver::FOR_RECOVERY)]
        private readonly RetainedDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private readonly Gate $gate,

    ) {}

    /**
     * The resolver of the retained draft of this id.
     */
    public static function withId(string $draftId): self
    {
        $selection = new DraftSelection($draftId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<RetainedDraftView>
     */
    protected function resolveValue(): Option
    {
        $readable = $this->draft->resolve()->filter($this->isReadable(...));

        return $readable->map(self::viewOf(...));
    }

    private function isReadable(RetainedDraft $draft): bool
    {
        return $this->gate->allows(AccessType::Read->ability(), $draft);
    }

    private static function viewOf(RetainedDraft $draft): RetainedDraftView
    {
        return $draft->view;
    }
}
