<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Sharing\Dtos\Support\TokenDigestSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Integrations\Models\GithubImport;
use PhpOption\Option;

/**
 * The import, whoever began it, whose running clone holds the credential of this digest; none when no clone holds it.
 *
 * @extends AbstractResolver<Option<GithubImport>>
 */
final class CloningImportResolver extends AbstractResolver
{
    /**
     * @param  GithubImportResolver<Option<GithubImport>>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(GithubImportResolver::ACROSS_ACTORS), Scoped(GithubImportResolver::CLONING_WITH, 'digest')]
        private readonly GithubImportResolver $import,

    ) {}

    /**
     * The resolver of the import whose clone holds this credential.
     */
    public static function withDigest(string $credentialDigest): self
    {
        $selection = new TokenDigestSelection($credentialDigest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<GithubImport>
     */
    protected function resolveValue(): Option
    {
        return $this->import->resolve();
    }
}
