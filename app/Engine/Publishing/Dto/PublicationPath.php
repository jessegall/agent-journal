<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use Illuminate\Container\Container;

/**
 * Where a file the journal gives an agent goes: one of its roots and a relative path below it that stays there.
 */
final class PublicationPath extends JournalDto
{
    /**
     * The names refused in every path besides each program's login file: the folder above, Git's and the journal's.
     */
    private const array REFUSED_NAMES = [
        '..',
        '.git',
        '.journal',
    ];

    private function __construct(
        public readonly PublicationRoot $root,
        public readonly string $relative,
    ) {}

    /**
     * The path below the root; refused when it is absolute, leaves the root, or names Git's folder, the journal's folder or
     * a login file.
     */
    public static function of(PublicationRoot $root, string $relative): self
    {
        $names = explode('/', $relative);
        $folderNames = array_filter($names, self::hasCharacters(...));
        $refused = array_intersect($names, [...self::REFUSED_NAMES, ...self::loginFileNames()]);
        $isAbsolute = str_starts_with($relative, '/') || str_starts_with($relative, '~') || str_contains($relative, '\\');

        $isRefused = $isAbsolute || $refused !== [] || count($folderNames) < count($names);

        if ($isRefused) {
            throw PublicationRefused::path($relative);
        }

        return new self($root, $relative);
    }

    /**
     * The name of the login file of every program the journal runs.
     *
     * @return list<string>
     */
    private static function loginFileNames(): array
    {
        $providers = Container::getInstance()->make(AccountProviderRegistry::class)->all();

        return array_map(static fn (AccountProvider $provider): string => $provider->loginFile(), $providers);
    }

    /**
     * The path a version lists by its key, its root first.
     */
    public static function fromKey(string $key): self
    {
        [$root, $relative] = explode('/', $key, 2);

        return self::of(PublicationRoot::from($root), $relative);
    }

    /**
     * The path as the version lists it, its root first.
     */
    public function key(): string
    {
        return "{$this->root->value}/{$this->relative}";
    }

    /**
     * Whether a part of a path holds a name, rather than nothing.
     */
    private static function hasCharacters(string $name): bool
    {
        return strlen($name) > 0;
    }
}
