<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Dto\WebPage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\MessageKeyFilter;
use App\Http\Data\PageActionData;
use App\Http\Support\RecordAddressReader;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\ChatSearchHitData;
use Domain\Chat\Enums\SearchScope;

/**
 * Reads only the queries and hits a search tool reported.
 */
final readonly class SearchMarkReader
{
    /**
     * The tools that may return hits.
     */
    private const string JOURNAL = 'mcp__journal__search';

    private const array WEB = ['WebSearch', 'web_search'];

    private const array FILES = ['Glob', 'Grep'];

    private const string SHELL = 'Bash';

    public function __construct(private RecordAddressReader $records, private ShellSearchReader $shell) {}

    /**
     * Whether the named tool can produce a search mark.
     */
    public function recognizes(string $tool): bool
    {
        return in_array($tool, [self::JOURNAL, self::SHELL, ...self::WEB, ...self::FILES], true);
    }

    /**
     * What the tool searched for and the hits it returned; none when they are unavailable.
     *
     * @param  DriverRunToolCall  $call
     * @return Option<ChatSearchData>
     */
    public function read(DriverRunToolCall $call): Option
    {
        $tool = $call->toolName();
        $input = json_decode($call->input, true);
        $output = $call->printed->getOrElse('');
        $body = json_decode($call->output->getOrElse('null'), true);

        if ($tool === self::SHELL) {
            $command = $call->request->detail->getOrElse('');
            $stdout = $body['stdout'] ?? $output;
            $exit = $body['exit_code'] ?? 0;

            if (! is_string($stdout) || $exit > 1 || preg_match('/^Process exited with code (?![01]$)\d+$/m', $stdout)) {
                return new None();
            }

            return $this->shell->read($command, $stdout, $call->workingFolder);
        }

        $words = $input['words'] ?? $input['query'] ?? $input['pattern'] ?? '';

        if ($call->hasFailed || ! is_string($words) || trim($words) === '' || ! MessageKeyFilter::allows($words)) {
            return new None();
        }

        if (in_array($tool, self::WEB, true)) {
            return self::webSearch($call, $words, $body);
        }

        if ($tool === self::JOURNAL) {
            $hits = json_decode($output, true);

            return $this->journalSearch($words, $hits);
        }

        $content = $body['content'] ?? null;

        if (is_string($content)) {
            return new Some($this->shell->fromOutput(SearchScope::Code, $words, $content, $call->workingFolder));
        }

        return self::fileSearch($words, $body, $call->workingFolder);
    }

    /**
     * The journal records returned by the tool, with their own addresses when available.
     *
     * @return Option<ChatSearchData>
     */
    private function journalSearch(string $words, mixed $rows): Option
    {
        if (! is_array($rows) || ! array_is_list($rows)) {
            return new None();
        }

        $hits = [];

        foreach (array_slice($rows, 0, ChatSearchData::HIT_LIMIT) as $row) {
            $record = $row['record'] ?? '';
            $title = $row['title'] ?? $record;

            if (! is_string($record) || ! is_string($title) || $title === '') {
                continue;
            }

            $href = Option::fromArraysValue($row, 'href')->filter(self::isLocalAddress(...));

            if ($href->isEmpty()) {
                $href = $this->addressOf($record);
            }

            $hits[] = new ChatSearchHitData($title, $href);
        }

        return new Some(new ChatSearchData(SearchScope::Journal, $words, count($rows), $hits));
    }

    /**
     * Whether the address is a path within the journal.
     */
    private static function isLocalAddress(mixed $value): bool
    {
        return is_string($value) && preg_match('~^/(?!/)[^\x00-\x20\\\\]*$~D', $value) === 1;
    }

    /**
     * The address of a hit from a version that only returned the record.
     *
     * @return Option<string>
     */
    private function addressOf(string $record): Option
    {
        return RecordReference::findInText($record)->flatMap($this->records->openActionOf(...))
            ->flatMap(static fn (PageActionData $action): Option => $action->href);
    }

    /**
     * The pages a web search returned; an unreported result list has no count.
     *
     * @return Option<ChatSearchData>
     */
    private static function webSearch(DriverRunToolCall $call, string $words, mixed $body): Option
    {
        if ($call->webPages === [] && ($body['results'] ?? null) !== []) {
            return new None();
        }

        $hits = array_map(self::webHit(...), $call->webPages);

        return new Some(ChatSearchData::of(SearchScope::Web, $words, $hits));
    }

    /**
     * The page title with its site beside it.
     */
    private static function webHit(WebPage $page): ChatSearchHitData
    {
        $site = Option::fromValue(parse_url($page->url, PHP_URL_HOST));

        return new ChatSearchHitData($page->title, new Some($page->url), $site);
    }

    /**
     * File names returned by a driver's file search.
     *
     * @param  string  $words
     * @param  mixed  $body
     * @param  Option<string>  $folder
     * @return Option<ChatSearchData>
     */
    private static function fileSearch(string $words, mixed $body, Option $folder): Option
    {
        $paths = $body['filenames'] ?? null;

        if (! is_array($paths)) {
            return new None();
        }

        $hits = [];

        foreach (array_slice($paths, 0, ChatSearchData::HIT_LIMIT) as $path) {
            if (is_string($path) && MessageKeyFilter::allows($path)) {
                $hits[] = ChatSearchHitData::ofFile($path, folder: $folder);
            }
        }

        $count = $body['numFiles'] ?? count($paths);
        $count = is_int($count) ? max(count($paths), $count) : count($paths);

        return new Some(new ChatSearchData(SearchScope::Files, $words, $count, $hits));
    }
}
