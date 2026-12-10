<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Types;

use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Support\ClientDeclarationSet;
use App\Deprecated\Support\Types\Exceptions\TypeOwnerRepeated;
use Illuminate\Support\Str;

/**
 * Which owner a PHP class's generated TypeScript type belongs to: the Core page owner that names it, the installed
 * domain whose namespace holds it, or Core; anything else is shared.
 *
 * @deprecated
 */
final readonly class TypeOwnerMap
{
    /**
     * @param  array<string, string>  $owners  owner key by namespace prefix, longest prefix first
     * @param  array<string, string>  $claims  owner key by class, for the types a Core page owner names
     */
    private function __construct(private array $owners, private array $claims) {}

    /**
     * @param  array<string, string>  $domainNames  each installed domain's name by its namespace
     *
     * @throws TypeOwnerRepeated when two page owners claim one class, or one owner two types of the same name
     */
    public static function of(array $domainNames, ClientDeclarationSet $declarations): self
    {
        // Core's root namespace, read from one of the types Core publishes.
        $actorNamespace = explode('\\', Actor::class);
        $coreRoot = $actorNamespace[0].'\\';
        $owners = [$coreRoot => 'core'];

        foreach ($domainNames as $namespace => $name) {
            $owners[$namespace.'\\'] = Str::kebab($name);
        }

        uksort($owners, fn (string $one, string $other) => strlen($other) <=> strlen($one));

        return new self($owners, self::claims($declarations));
    }

    public function ownerOf(string $className): string
    {
        if ($this->hasTypeOwner($className)) {
            return $this->claims[$className];
        }

        foreach ($this->owners as $prefix => $owner) {
            if ($this->hasNamespacePrefix($className, $prefix)) {
                return $owner;
            }
        }

        return 'shared';
    }

    public static function symbolOf(string $className): string
    {
        return class_basename($className);
    }

    /**
     * Every owner key, in order.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $keys = $this->distinctKeys();

        sort($keys);

        return $keys;
    }

    /**
     * The owner of each class a Core page owner names as its own, such as the Accounts page data under accounts.
     *
     * @return array<string, string>
     */
    private static function claims(ClientDeclarationSet $declarations): array
    {
        $claims = [];

        foreach ($declarations->owners() as $owner) {
            $symbols = [];

            foreach (array_unique($owner->types) as $className) {
                if (self::hasExistingClaim($className, $claims)) {
                    throw TypeOwnerRepeated::forClass($className, $claims[$className], $owner->key);
                }

                $symbol = self::symbolOf($className);

                if (self::hasClaimedSymbol($symbol, $symbols)) {
                    throw TypeOwnerRepeated::forSymbol($symbol, $owner->key);
                }

                $claims[$className] = $owner->key;
                $symbols[] = $symbol;
            }
        }

        return $claims;
    }

    private function hasNamespacePrefix(string $className, string $prefix): bool
    {
        return str_starts_with($className, $prefix);
    }

    /** @param array<string, string> $claims */
    private static function hasExistingClaim(string $className, array $claims): bool
    {
        return array_key_exists($className, $claims);
    }

    /** @param list<string> $symbols */
    private static function hasClaimedSymbol(string $symbol, array $symbols): bool
    {
        return in_array($symbol, $symbols, true);
    }

    /** @return list<string> */
    private function distinctKeys(): array
    {
        $unique = array_unique([...array_values($this->owners), ...array_values($this->claims), 'shared']);

        return array_values($unique);
    }

    private function hasTypeOwner(string $className): bool
    {
        return array_key_exists($className, $this->claims);
    }
}
