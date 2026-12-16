<?php

declare(strict_types=1);

namespace App\Drivers;

/**
 * Computes the logical keys of agent images, each a full SHA-256 of its inputs in one canonical order, so the same
 * inputs always give the same key and one changed byte gives another.
 */
final readonly class ImageKeyCalculator
{
    /**
     * The version of the recipe renderer; a renderer that writes recipes differently gives every key anew.
     */
    public const string RENDERER = 'agent-image-renderer:1';

    /**
     * The key of a provider image: its platform, pinned base, recipes, renderer, the files it takes by source and
     * destination with their modes and hashes, and its complete locks.
     *
     * @param  array{platform: string, base: string, recipes: array<string, string>, files: array<string, string>, locks: array<string, string>}  $inputs
     * @return string
     */
    public function provider(array $inputs): string
    {
        return $this->keyOf('provider', $inputs);
    }

    /**
     * The key of an install step: its platform, renderer, locked recipe and base, prefix, the files it takes, and its
     * prerequisites in order by key and inspected id; no provider unless the step needs one.
     *
     * @param  array{platform: string, recipe: string, base: string, prefix: string, files: array<string, string>, prerequisites: list<array{key: string, id: string}>}  $inputs
     * @return string
     */
    public function step(array $inputs): string
    {
        return $this->keyOf('step', $inputs);
    }

    /**
     * The key of an assembled image: the provider's image id, the steps sorted by key with their ids and prefixes, the
     * exports, the provider's PATH and the renderer; never a private tag, a profile, a check or a label.
     *
     * @param  array{provider: string, steps: list<array{key: string, id: string, prefix: string}>, exports: array<string, string>, path: string}  $inputs
     * @return string
     */
    public function final(array $inputs): string
    {
        usort($inputs['steps'], self::byKey(...));

        return $this->keyOf('final', $inputs);
    }

    /**
     * The key of a qualification: the machine, its platform, the actual final image id, the manifest, the provider's
     * inputs and id, and the check policy.
     *
     * @param  array{machine: string, platform: string, image: string, manifest: array<string, mixed>, provider: array<string, mixed>, policy: string}  $inputs
     * @return string
     */
    public function qualification(array $inputs): string
    {
        return $this->keyOf('qualification', $inputs);
    }

    /**
     * The SHA-256 of the type of key and its inputs, each array's keys sorted at every level.
     *
     * @param  string  $type
     * @param  array<string, mixed>  $inputs
     * @return string
     */
    private function keyOf(string $type, array $inputs): string
    {
        $canonical = [
            'type' => $type,
            'renderer' => self::RENDERER,
            'inputs' => self::sorted($inputs),
        ];

        return hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * The value with the keys of every map in it sorted; a list keeps its order.
     */
    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::sorted(...), $value);
    }

    /**
     * The order of two steps by their key.
     *
     * @param  array{key: string}  $first
     * @param  array{key: string}  $second
     * @return int
     */
    private static function byKey(array $first, array $second): int
    {
        return strcmp($first['key'], $second['key']);
    }
}
