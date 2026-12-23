<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\ResponseSizeLimit;
use Domain\Plugins\Data\PluginListEntryData;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/**
 * Reads a list of plugins from a public https address an owner gives, without following a redirect, and checks that
 * every entry names a key, a version, an https repository, a tag or branch and the exact commit, and nothing else.
 */
final readonly class PluginListReader
{
    /**
     * The most bytes a list may have.
     */
    private const int BYTES_LIMIT = 262_144;

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 20;

    /**
     * The most entries a list may hold.
     */
    private const int ENTRIES_LIMIT = 200;

    /**
     * The format of list the journal reads.
     */
    private const int FORMAT = 1;

    /**
     * The fields every entry holds, and no other.
     */
    private const array ENTRY_FIELDS = ['commit', 'key', 'repository', 'revision', 'version'];

    /**
     * The shape of a full commit.
     */
    private const string COMMIT_PATTERN = '/^[0-9a-f]{40}$/';

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * The entries of the list at the address.
     *
     * @param  string  $url
     * @return list<PluginListEntryData>
     */
    public function entriesOf(string $url): array
    {
        $response = $this->responseOf($url);

        if ($response->redirect()) {
            throw PluginRefused::redirected();
        }

        if (! $response->successful()) {
            throw PluginRefused::unreachable();
        }

        $list = $response->json();
        $list = is_array($list) ? $list : [];

        return self::entriesIn($list);
    }

    /**
     * The answer of the address, refused when it is not public https or cannot be reached.
     */
    private function responseOf(string $url): Response
    {
        $limit = new ResponseSizeLimit(self::BYTES_LIMIT);

        try {
            return $this->http->toPublicUrl($url, $limit, self::SECONDS_LIMIT)->get($url);
        } catch (PublicAddressRefused $refused) {
            throw PluginRefused::notHttps($refused);
        } catch (ConnectionException $failed) {
            throw PluginRefused::unreachable($failed);
        }
    }

    /**
     * The entries of a list of the known format; refused for any other shape.
     *
     * @param  array<array-key, mixed>  $list
     * @return list<PluginListEntryData>
     */
    private static function entriesIn(array $list): array
    {
        $plugins = $list['plugins'] ?? null;

        ksort($list);

        $isKnown = array_keys($list) === ['format', 'plugins'] && ($list['format'] ?? 0) === self::FORMAT
            && is_array($plugins) && array_is_list($plugins) && count($plugins) <= self::ENTRIES_LIMIT;

        if (! $isKnown) {
            throw PluginRefused::invalidList();
        }

        return array_map(self::entryOf(...), $plugins);
    }

    /**
     * One entry of the list; refused when a field is missing, unknown or not a text, or it names no commit or https.
     */
    private static function entryOf(mixed $entry): PluginListEntryData
    {
        $fields = is_array($entry) ? $entry : [];

        ksort($fields);

        $isWhole = array_keys($fields) === self::ENTRY_FIELDS
            && count(array_filter($fields, is_string(...))) === count(self::ENTRY_FIELDS);

        if (! $isWhole) {
            throw PluginRefused::invalidList();
        }

        $isPinned = preg_match(self::COMMIT_PATTERN, $fields['commit']) === 1
            && str_starts_with($fields['repository'], 'https://');

        if (! $isPinned) {
            throw PluginRefused::invalidList();
        }

        return PluginListEntryData::from($fields);
    }
}
