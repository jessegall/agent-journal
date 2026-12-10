<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Illuminate\Support\Str;
use Tests\Architecture\Validators\StateTypeKeyValidator;
use Tests\Architecture\TestCase;

/**
 * A state type key starts with the key of what owns the state: core for a Core state, the domain's own key for a
 * domain's state, so a key never names an area the state no longer lives in.
 */
final class StateTypeKeyTest extends TestCase
{
    private const array FOLDERS = ['app', 'domain', 'tests/Fixtures/Domains'];

    public function test_every_state_type_key_starts_with_its_owner(): void
    {
        $misnamed = [];

        foreach ($this->stateTypes() as [$class, $key]) {
            $owner = self::ownerKeyOf($class);

            if (! str_starts_with($key, "{$owner}.")) {
                $misnamed[] = "{$class} declares {$key}; its key starts with {$owner}.";
            }
        }

        $this->assertSame([], $misnamed);
    }

    /**
     * Nothing is released yet, so no stored state of an older shape exists to read: every state type is at schema
     * version 1 until version 6 ships.
     */
    public function test_every_state_type_is_at_schema_version_one(): void
    {
        $later = [];

        foreach ($this->stateTypes() as [$class, , $version]) {
            if ($version !== '1') {
                $later[] = "{$class} declares schema version {$version}";
            }
        }

        $this->assertSame([], $later);
    }

    /**
     * The key a class's owner gives its state types: core for App, the domain's name in snake case otherwise.
     */
    private static function ownerKeyOf(string $class): string
    {
        if (str_starts_with($class, 'App\\')) {
            return 'core';
        }

        $domain = preg_replace('/^(?:Domain|Tests\\\\Fixtures\\\\Domains)\\\\([^\\\\]+)\\\\.*$/', '$1', $class);

        return Str::snake((string) $domain);
    }

    /**
     * Every state type under the folders, each as its class, key and schema version, sorted by class.
     *
     * @return list<array{string, string, string}>
     */
    private function stateTypes(): array
    {
        $types = [];

        foreach (self::validatorFindings(StateTypeKeyValidator::class, self::FOLDERS) as $facts) {
            foreach ($facts as $fact) {
                $types[] = explode("\t", $fact, 3);
            }
        }

        sort($types);

        return $types;
    }
}
