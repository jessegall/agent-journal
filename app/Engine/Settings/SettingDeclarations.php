<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use PhpOption\Option;

/**
 * Every setting the listed domains declare, by its key.
 */
final readonly class SettingDeclarations
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * @return Option<SettingDeclaration>
     */
    public function find(string $key): Option
    {
        $declaration = $this->all()[$key] ?? null;

        return Option::fromValue($declaration);
    }

    /**
     * @return array<string, SettingDeclaration>
     */
    public function all(): array
    {
        $declarations = array_merge([], ...array_map(self::settingsOf(...), $this->domains->domains()));
        $keys = array_map(static fn (SettingDeclaration $declaration): string => $declaration->key, $declarations);

        return array_combine($keys, $declarations);
    }

    /**
     * @return list<SettingDeclaration>
     */
    private static function settingsOf(Domain $domain): array
    {
        return $domain->settings();
    }
}
