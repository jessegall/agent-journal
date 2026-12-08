<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\Concerns\GithubImportResolverIdeSupport;
use Domain\Integrations\Resolvers\Scopes\GithubImportResolverScopes;
use Exception;

/**
 * The GithubImport records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubImport>
 */
class GithubImportResolver extends ModelResolver
{
    use GithubImportResolverIdeSupport;
    use GithubImportResolverScopes;

    /**
     * An import that is gone was cleaned up after its clone ended.
     */
    protected static function missing(string $id): Exception
    {
        return GithubImportRefused::ended($id);
    }

    /**
     * The clone running with the credential of this digest, whoever asked for it.
     *
     * @return ScopedRecordSelection<GithubImport>
     */
    public static function cloningByDigest(string $credentialDigest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->cloningWith($credentialDigest));
    }
}
