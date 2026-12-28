<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

/**
 * The read of a list in a panel: it says in its headers how many pages of each group the panel shows, and which items it
 * holds.
 */
#[Scoped]
final class PanelListRequest extends FormRequest
{
    /**
     * The header that holds the number of pages by the key of the group, as JSON.
     */
    public const string PAGE_COUNTS = 'Journal-Panel-List-Pages';

    /**
     * The header that holds how many items the panel shows by the key of the group, as JSON.
     */
    public const string SHOWN_COUNTS = 'Journal-Panel-List-Shown';

    /**
     * The most items of a group a read brings because the panel shows them.
     */
    private const int SHOWN_LIMIT = 100;

    /**
     * The header that holds the version of each item the panel holds by its key, as JSON.
     */
    public const string HELD_VERSIONS = 'Journal-Panel-List-Held';

    /**
     * What stands in a version between the digest of the item and the time until which its words hold.
     */
    private const string VERSION_SEPARATOR = '.';

    /**
     * The version of an item with the digest, whose words about an age hold until the moment; for good without one.
     *
     * @param  string  $digest
     * @param  Option<CarbonImmutable>  $holdsUntil
     * @return string
     */
    public static function versionOf(string $digest, Option $holdsUntil = new None()): string
    {
        $prefix = $digest.self::VERSION_SEPARATOR;

        return $holdsUntil
            ->map(static fn (CarbonImmutable $expiry): string => $prefix.$expiry->getTimestamp())
            ->getOrElse($prefix);
    }

    /**
     * Whether the panel holds the item with the digest, and its words about an age still hold.
     */
    public function holds(string $key, string $digest): bool
    {
        $version = (string) $this->jsonHeader(self::HELD_VERSIONS)->get($key);
        $versionFields = explode(self::VERSION_SEPARATOR, $version, 2);
        $expiry = Option::fromArraysValue($versionFields, 1);

        $isOutdated = $expiry
            ->filter(static fn (string $end): bool => CarbonImmutable::now()->getTimestamp() >= (int) $end)
            ->isDefined();

        return $versionFields[0] === $digest && ! $isOutdated;
    }

    /**
     * How many pages of the group the panel shows, the first alone when the read names no more.
     */
    public function pageCountOf(string $group): int
    {
        return max(1, (int) $this->jsonHeader(self::PAGE_COUNTS)->get($group));
    }

    /**
     * How many items of the group the panel shows, also those that joined it since it was read; at most as many as a read
     * brings.
     */
    public function shownCountOf(string $group): int
    {
        return min(self::SHOWN_LIMIT, (int) $this->jsonHeader(self::SHOWN_COUNTS)->get($group));
    }

    /**
     * The headers hold nothing to validate: a group they do not name shows its first page, and an item is built.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * What the header holds, by its keys, read once in a request; nothing for one that is not sent or holds no list.
     *
     * @param  string  $name
     * @return Collection<array-key, mixed>
     */
    private function jsonHeader(string $name): Collection
    {
        return once(function () use ($name): Collection {
            $header = Option::fromValue($this->header($name));
            $values = $header->map(json_decode(?, true))->filter(is_array(...));

            return new Collection($values->getOrElse([]));
        });
    }
}
