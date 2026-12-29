<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Illuminate\Container\Attributes\Scoped;

/**
 * Says which paths hold keys, sign-ins or the journal's own files, so no agent reads them outside its folder and no
 * plugin gets one, on whichever way it asks. The folders of the drivers count in a home folder alone: a project may
 * have one of its own.
 */
#[Scoped]
final readonly class PrivatePathRule
{
    /**
     * A part of a path that is private wherever it stands, or a pattern that could stand for one. One that ends in the
     * extension of an ordinary file, such as *.md, stands for none.
     */
    private const string PRIVATE_PART = '~(?:^|/)(?:'
        .'\.(?:ssh|aws|gnupg|kube|docker|netrc|npmrc|pgpass|git-credentials|credentials[^/]*|journal)'
        .'|\.env(?!\.example)[^/]*|Keychains|auth\.json|id_(?:rsa|dsa|ecdsa|ed25519)[^/]*'
        .'|[^/]+\.(?:pem|key|p12|pfx)|\.[^/]*[*?\[{][^/]*'
        .'|(?![^/]+\.\w+(?:/|$))[*?\[{][^/]*'
        .')(?:/|$)~i';

    /**
     * The start of a path in a home folder, as a shell line or a text writes it.
     */
    private const string HOME = '(?:\~|\$HOME|\$\{HOME\}|/(?:Users|home)/[^/]+|/root)';

    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * Whether a part of the path is private, or could stand for something private.
     */
    public function matches(string $path): bool
    {
        return preg_match(self::PRIVATE_PART, $path) === 1 || $this->isOfDriver($path);
    }

    /**
     * Whether the path lies in the folder a driver keeps in a home folder, or is a file of the same name beside it.
     */
    private function isOfDriver(string $path): bool
    {
        $names = implode('|', array_map(preg_quote(...), $this->providers->homeCacheFolders()));

        return preg_match('~^'.self::HOME."/(?:{$names})(?:[/.]|$)~i", $path) === 1;
    }
}
