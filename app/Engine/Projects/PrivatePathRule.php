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
     * The names that are private wherever they stand in a path; the program in Rust has the same lists.
     */
    public const array NAMES = [
        '.ssh',
        '.aws',
        '.gnupg',
        '.kube',
        '.docker',
        '.netrc',
        '.npmrc',
        '.pgpass',
        '.git-credentials',
        '.journal',
        'keychains',
        'auth.json',
        '.pypirc',
        '.azure',
        '.terraform.d',
        '.vault-token',
        '.password-store',
        '.zsh_history',
        '.zsh_sessions',
        '.bash_history',
        '.psql_history',
        '.mysql_history',
        'cookies',
        'logins.json',
        'login data',
        'firefox',
        '.mozilla',
        'chrome',
        'chromium',
        'credentials.json',
        '.mcp.json',
        '.dev.vars',
        '.yarnrc.yml',
    ];

    /**
     * How a private name begins, whatever comes after it.
     */
    public const array BEGINNINGS = [
        '.credentials',
        'id_rsa',
        'id_dsa',
        'id_ecdsa',
        'id_ed25519',
        '.journal.',
    ];

    /**
     * How the name of a file with a key or a dump of a database ends.
     */
    public const array ENDINGS = [
        '.pem',
        '.key',
        '.p12',
        '.pfx',
        '.sql',
        '.dump',
        '.sql.gz',
        '.sql.bz2',
        '.sql.zst',
        '.dump.gz',
        '.tfvars',
        '.tfstate',
        '.tfstate.backup',
        '.jks',
        '.keystore',
        '.kdbx',
        '.ppk',
    ];

    /**
     * The folders and files that are private where their names follow each other.
     */
    public const array PATHS = [
        '.cargo/credentials',
        '.cargo/credentials.toml',
        '.gem/credentials',
        '.config/gh',
        '.config/gcloud',
        '.config/journal',
        '.claude/settings.local.json',
    ];

    /**
     * The folders in a home folder that hold a sign-in next to what a program keeps there.
     */
    public const array SIGN_IN_HOLDERS = ['.config', '.claude', '.codex', '.composer'];

    /**
     * The folders in a home folder whose whole contents are a sign-in.
     */
    public const array SIGN_IN_FOLDERS = ['.config/gh', '.config/gcloud', '.config/journal'];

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
        // As written too: a step up behind a private name does not hide it.
        $spellings = [ComparablePath::folded($path), ComparablePath::of($path)];

        $isNamed = array_any(
            $spellings,
            static fn (string $spelling): bool => preg_match(self::privatePart(), $spelling) === 1,
        );

        return $isNamed || $this->isOfDriver($path);
    }

    /**
     * Whether the path in a home folder is a sign-in, which stays closed also in a folder that is open.
     */
    public static function isSignIn(string $path): bool
    {
        $folders = self::alternatives(self::SIGN_IN_FOLDERS);
        $pattern = '~^'.self::HOME."/(?:(?:{$folders})(?:/|$)|(?:.*/)?(?:auth\\.json|\\.credentials[^/]*)$)~i";

        return preg_match($pattern, ComparablePath::of($path)) === 1;
    }

    /**
     * Whether going through the folder would reach a sign-in.
     */
    public static function holdsSignIns(string $folder): bool
    {
        $holders = self::alternatives(self::SIGN_IN_HOLDERS);

        $pattern = '~^'.self::HOME."/(?:{$holders})/?$~i";

        return self::isSignIn($folder) || preg_match($pattern, ComparablePath::of($folder)) === 1;
    }

    /**
     * A part of a path that is private wherever it stands, or a pattern that could stand for one. One that ends in the
     * extension of an ordinary file, such as *.md, stands for none.
     */
    private static function privatePart(): string
    {
        $names = self::alternatives([...self::NAMES, ...self::PATHS]);
        $beginnings = self::alternatives(self::BEGINNINGS);
        $endings = self::alternatives(self::ENDINGS);

        return '~(?:^|/)(?:'
            ."(?:{$names})"
            .'|\.env(?!\.example)[^/]*'
            ."|(?:{$beginnings})[^/]*"
            ."|[^/]+(?:{$endings})"
            .'|\.[^/]*[*?\[{][^/]*'
            .'|[^/]*\{[^/]*'
            .'|(?![^/]+\.\w+(?:/|$))[*?\[][^/]*'
            .')(?:/|$)~i';
    }

    /**
     * The names as the alternatives of a pattern.
     *
     * @param  list<string>  $names
     * @return string
     */
    private static function alternatives(array $names): string
    {
        return implode('|', array_map(static fn (string $name): string => preg_quote($name, '~'), $names));
    }

    /**
     * Whether the path lies in the folder a driver keeps in a home folder, or is a file of the same name beside it.
     */
    private function isOfDriver(string $path): bool
    {
        $names = implode('|', array_map(preg_quote(...), $this->providers->homeCacheFolders()));

        return preg_match('~^'.self::HOME."/(?:{$names})(?:[/.]|$)~i", ComparablePath::of($path)) === 1;
    }
}
