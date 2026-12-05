<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Each place frontend code reads or writes a value of the address's query: a selection such as ?project= or ?tab= is
 * the page's own route path, and only a list's search words, filter and page number stay query values, which the list
 * query helpers own (rule 157). Tests and the generated route helpers are left out.
 */
final readonly class AddressQueryReads
{
    private const string QUERY_ACCESS = '/\bsearchParams\b|\bURLSearchParams\b/';

    /**
     * The files that own a list's query values: its search words, filter and page number.
     */
    private const array LIST_QUERY_OWNERS = [
        'resources/js/composables/useListQuery.ts',
        'resources/js/components/list/ListPager.vue',
    ];

    /**
     * The folders of generated route helpers.
     */
    private const array GENERATED = [
        'resources/js/wayfinder/',
        'resources/js/routes/',
        'resources/js/actions/',
        'resources/js/generated/',
    ];

    public function __construct(private string $root) {}

    /**
     * @return list<string>
     */
    public function findings(): array
    {
        $findings = [];

        foreach (new FrontendFiles($this->root)->paths(['js', 'ts', 'vue']) as $file) {
            $path = substr($file, strlen($this->root) + 1);

            if (! $this->isJudged($path)) {
                continue;
            }

            foreach (explode("\n", (string) file_get_contents($file)) as $index => $line) {
                if (preg_match(self::QUERY_ACCESS, $line) === 1) {
                    $lineNumber = $index + 1;
                    $findings[] = "{$path}:{$lineNumber}";
                }
            }
        }

        sort($findings);

        return $findings;
    }

    private function isJudged(string $path): bool
    {
        $isTest = str_contains($path, '.test.');
        $isGenerated = array_any(self::GENERATED, fn (string $folder) => str_starts_with($path, $folder));

        return ! $isTest && ! $isGenerated && ! in_array($path, self::LIST_QUERY_OWNERS, true);
    }
}
