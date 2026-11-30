<?php

declare(strict_types=1);

namespace App\Support\Types;

use App\Actors\Contracts\Actor;
use App\CorePages;
use App\Exceptions\TypeOwnerRepeated;
use App\Http\Components\Component\Component;
use App\Support\ClientDeclarations;
use App\Support\DomainRegistry;
use App\Support\Reflector;
use Illuminate\Support\Str;

/**
 * Which owner a PHP class's generated TypeScript type belongs to: the Core page owner that names it, the installed
 * domain whose namespace holds it, or Core; anything else is shared.
 */
final readonly class TypeOwners
{
    /**
     * @param  array<string, string>  $owners  owner key by namespace prefix, longest prefix first
     * @param  array<string, string>  $claims  owner key by class, for the types a Core page owner names
     */
    private function __construct(private array $owners, private array $claims) {}

    /**
     * @throws TypeOwnerRepeated when two page owners claim one class, or one owner two types of the same name
     */
    public static function of(DomainRegistry $registry, ClientDeclarations $declarations): self
    {
        // Core's root namespace, read from one of the types Core publishes.
        $coreRoot = implode('\\', array_slice(explode('\\', Actor::class), 0, 1)).'\\';
        $owners = [$coreRoot => 'core'];

        foreach ($registry->all() as $entry) {
            $owners[$entry->namespace.'\\'] = Str::kebab($entry->name);
        }

        uksort($owners, fn (string $one, string $other) => strlen($other) <=> strlen($one));

        return new self($owners, self::claims($declarations));
    }

    public function ownerOf(string $className): string
    {
        if (array_key_exists($className, $this->claims)) {
            return $this->claims[$className];
        }

        foreach ($this->owners as $prefix => $owner) {
            if (str_starts_with($className, $prefix)) {
                return $owner;
            }
        }

        return 'shared';
    }

    public static function symbolOf(string $className): string
    {
        $parts = explode('\\', $className);
        $pages = array_search('Pages', $parts, true);

        if ($pages !== false && Reflector::of($className)->isSubclassOf(Component::class)) {
            return implode('', array_slice($parts, $pages + 1));
        }

        return class_basename($className);
    }

    /**
     * Every owner key, in order.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $keys = array_values(array_unique([...array_values($this->owners), ...array_values($this->claims), 'shared']));

        sort($keys);

        return $keys;
    }

    /**
     * The owner of each class a Core page owner names as its own, such as the Accounts page data under accounts.
     *
     * @return array<string, string>
     */
    private static function claims(ClientDeclarations $declarations): array
    {
        $claims = [];

        foreach ([
            CorePages::loginOwner(),
            ...$declarations->owners(),
        ] as $owner) {
            $symbols = [];
            $pageTypes = array_map(fn ($page) => $page->surface->type, $owner->pages);

            $drawables = array_filter(
                [...$pageTypes, ...array_column($owner->sections, 'dataClass')],
                fn (string $type) => Reflector::of($type)->isSubclassOf(Component::class),
            );

            foreach ($owner->pages as $page) {
                array_push($drawables, ...array_column($page->componentSlots, 'type'));

                if ($page->window !== null && Reflector::of($page->window->type)->isSubclassOf(Component::class)) {
                    $drawables[] = $page->window->type;
                }
            }

            foreach (array_unique([...$owner->types, ...$owner->nativeParts, ...$drawables]) as $className) {
                if (array_key_exists($className, $claims)) {
                    throw TypeOwnerRepeated::forClass($className, $claims[$className], $owner->key);
                }

                $symbol = self::symbolOf($className);

                if (in_array($symbol, $symbols, true)) {
                    throw TypeOwnerRepeated::forSymbol($symbol, $owner->key);
                }

                $claims[$className] = $owner->key;
                $symbols[] = $symbol;
            }
        }

        return $claims;
    }
}
