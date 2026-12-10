<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Integrations\Dtos\Support\ActorRecordSelection;
use Domain\Integrations\Models\GithubImport;
use Illuminate\Support\Collection;

/**
 * The exports among these that the owner's imports have reserved, by id.
 *
 * @extends AbstractResolver<list<string>>
 *
 * @deprecated
 */
final class ReservedExportResolver extends AbstractResolver
{
    /**
     * @param  GithubImportResolver<Collection<int, GithubImport>>  $imports
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly GithubImportResolver $imports,

        // ----------[ Dependencies ]----------

        private readonly ActorRecordSelection $page,

    ) {}

    /**
     * The resolver of the reserved exports among these.
     *
     * @param  string|list<string>  ...$ids
     */
    public static function among(ActorReference $owner, array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        $selection = new ActorRecordSelection($owner, $flatIds);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        $exports = $this->imports->ownedBy($this->page->actor)->pendingExports($this->page->ids)->resolve()->pluck('export_id')->unique();

        return array_values($exports->all());
    }
}
