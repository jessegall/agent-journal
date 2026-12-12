<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use PhpOption\Option;

/**
 * Every setting the listed domains declare, by its key.
 */
final readonly class SettingDeclarationRegistry
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * The declaration of the setting, none when no domain declares it.
     *
     * @return Option<SettingDeclaration>
     */
    public function find(string $key): Option
    {
        $declaration = $this->all()[$key] ?? null;

        return Option::fromValue($declaration);
    }

    /**
     * Every declared setting, by key.
     *
     * @return array<string, SettingDeclaration>
     */
    public function all(): array
    {
        $perDomain = array_map(self::settingsOf(...), $this->domains->domains());
        $declarations = array_merge([], ...$perDomain);
        $keys = array_map(static fn (SettingDeclaration $declaration): string => $declaration->key, $declarations);

        return array_combine($keys, $declarations);
    }

    /**
     * The settings one domain declares.
     *
     * @return list<SettingDeclaration>
     */
    private static function settingsOf(Domain $domain): array
    {
        return $domain->settings();
    }
}
