<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Bus\Routines\RoutineRecord;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(GithubImport::class, [new PredicateScope('acrossActors')])]
final readonly class ReadGithubClone
{
    /**
     * @param  GithubImportResolver<Option<GithubImport>>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Bind('selection.id'), Lock]
        private GithubImportResolver $import,

    ) {}

    public static function forId(string $id): GithubImport|null
    {
        $reader = RoutineRecord::readerForId(self::class, $id);

        return $reader->read()->getOrElse(null);
    }

    /**
     * @return Option<GithubImport>
     */
    public function read(): Option
    {
        return $this->import->resolve();
    }
}
