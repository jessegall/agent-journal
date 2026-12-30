<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Support\Header;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends of a list that is read again only the items the browser does not show yet. Of an item it does show just the
 * digest comes, by which the browser puts its own in that place. The list is always worked out whole here, so what is
 * gone, moved or found by a search is never a guess of the browser.
 */
final readonly class LeaveOutShownItems
{
    /**
     * The header with the digests of the items the browser shows in the values it asks for.
     */
    public const string SHOWN_ITEMS_HEADER = 'Journal-Shown-Items';

    /**
     * The field that holds the digest of an item that is left out.
     */
    public const string LEFT_OUT = '$shown';

    /**
     * The fewest bytes an item takes to be left out; a smaller one costs less than its digest.
     */
    public const int LEAST_BYTES = 64;

    /**
     * How an item is written to take its digest, the same as a browser writes it.
     */
    private const int JSON = JSON_THROW_ON_ERROR
        | JSON_UNESCAPED_SLASHES
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_LINE_TERMINATORS;

    /**
     * Answers the request, without the items the browser shows already.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $digests = (string) $request->header(self::SHOWN_ITEMS_HEADER);
        $response = $next($request);

        if ($digests === '' || ! $response instanceof JsonResponse || ! $response->headers->has(Header::INERTIA)) {
            return $response;
        }

        $page = $response->getData();
        $shown = array_fill_keys(explode(',', $digests), true);

        foreach (explode(',', (string) $request->header(Header::PARTIAL_ONLY)) as $name) {
            if (! self::isMerged($page, $name)) {
                self::shortenAt($page->props, explode('.', $name), $shown);
            }
        }

        return $response->setData($page);
    }

    /**
     * The digest of the item: two checksums of its text, 64 bits together, which a browser works out without a wait.
     */
    public static function digestOf(string $text): string
    {
        return hash('crc32b', $text).hash('crc32c', $text);
    }

    /**
     * Whether Inertia joins the value, or a list in it, with the one shown: it does so by the fields of its items, which
     * one that is left out has not.
     */
    private static function isMerged(stdClass $page, string $name): bool
    {
        $merged = [...$page->mergeProps ?? [], ...$page->prependProps ?? [], ...$page->deepMergeProps ?? []];

        return array_any($merged, static fn (string $path): bool => str_starts_with("{$path}.", "{$name}.")
            || str_starts_with("{$name}.", "{$path}."));
    }

    /**
     * Shortens the value at the path, when the answer holds it.
     *
     * @param  stdClass  $props
     * @param  non-empty-list<string>  $path
     * @param  array<string, true>  $shown
     */
    private static function shortenAt(stdClass $props, array $path, array $shown): void
    {
        $name = array_shift($path);

        if (! isset($props->{$name})) {
            return;
        }

        if ($path === []) {
            $props->{$name} = self::shortened($props->{$name}, $shown);
        } elseif ($props->{$name} instanceof stdClass) {
            self::shortenAt($props->{$name}, $path, $shown);
        }
    }

    /**
     * The value with every list in it shortened.
     *
     * @param  mixed  $value
     * @param  array<string, true>  $shown
     * @return mixed
     */
    private static function shortened(mixed $value, array $shown): mixed
    {
        if (is_array($value)) {
            return array_map(static fn (mixed $item): mixed => self::shortenedItem($item, $shown), $value);
        }

        if ($value instanceof stdClass) {
            foreach (get_object_vars($value) as $name => $part) {
                $value->{$name} = self::shortened($part, $shown);
            }
        }

        return $value;
    }

    /**
     * The item of a list: its digest alone when the browser shows it, else the item with its own lists shortened.
     *
     * @param  mixed  $item
     * @param  array<string, true>  $shown
     * @return mixed
     */
    private static function shortenedItem(mixed $item, array $shown): mixed
    {
        if (! $item instanceof stdClass) {
            return self::shortened($item, $shown);
        }

        $text = json_encode($item, self::JSON);
        $digest = self::digestOf($text);

        if (strlen($text) >= self::LEAST_BYTES && isset($shown[$digest])) {
            return [self::LEFT_OUT => $digest];
        }

        return self::shortened($item, $shown);
    }
}
