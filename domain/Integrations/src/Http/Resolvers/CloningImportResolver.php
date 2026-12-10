<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Integrations\Dtos\Support\CredentialDigestSelection;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use PhpOption\Option;

/**
 * The import of any actor that clones with a credential digest; none when no import does.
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

        #[Optional]
        private readonly GithubImportResolver $import,

        // ----------[ Dependencies ]----------

        private readonly CredentialDigestSelection $page,

    ) {}

    /**
     * The resolver of the import that clones with the digest.
     */
    public static function withDigest(string $credentialDigest): self
    {
        $selection = new CredentialDigestSelection($credentialDigest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<GithubImport>
     */
    protected function resolveValue(): Option
    {
        return $this->import->anyCloningWith($this->page->credentialDigest)->resolve();
    }
}
