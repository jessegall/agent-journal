<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Parsing\MatchRemover;
use Domain\Artifacts\Still\CssPiece;
use Domain\Artifacts\Still\CssTokenizer;
use Domain\Artifacts\Still\CssType;
use Domain\Artifacts\Still\ScreenNotShown;

/**
 * Reads what the files of a design system say about it: its rules, its components and what its stylesheet asks from
 * outside.
 */
final readonly class SystemContent
{
    /**
     * The file that holds the rules of a system.
     */
    public const string RULES_FILE = 'README.md';

    private const string RULE = '/^\s*(?:[-*+]|\d+\.)\s+\S/m';

    private const string FENCED = '/^```.*?^```/ms';

    private const string STYLED = '/\.([A-Za-z_][A-Za-z0-9_-]{0,63})(?![^{}]*[;}])/';

    private const string COMMENT = '/\/\*.*?\*\//s';

    private const string CLASS_ATTRIBUTE = '/\sclass="([^"]{0,500})"/';

    private const string COMPONENT = '/\Acomponents\/([^\/]+)\/(?:README\.md|preview\.html)\z/';

    /**
     * How many rules the text lists, one for each item of a list in it.
     */
    public function ruleCount(string $rules): int
    {
        return (int) preg_match_all(self::RULE, MatchRemover::remove(self::FENCED, $rules));
    }

    /**
     * The names of the components the files make up, in the order of the alphabet.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function componentsOf(array $paths): array
    {
        $names = [];

        foreach ($paths as $path) {
            if (preg_match(self::COMPONENT, $path, $found) === 1) {
                $names[$found[1]] = true;
            }
        }

        $names = array_map(strval(...), array_keys($names));

        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return $names;
    }

    /**
     * The names of the classes the stylesheet styles, each once.
     *
     * @param  string  $css
     * @return list<string>
     */
    public function classesOf(string $css): array
    {
        preg_match_all(self::STYLED, MatchRemover::remove(self::COMMENT, $css), $found);

        return array_values(array_unique($found[1]));
    }

    /**
     * The names of the classes the markup puts on its elements, each once.
     *
     * @param  string  $html
     * @return list<string>
     */
    public function classesUsed(string $html): array
    {
        preg_match_all(self::CLASS_ATTRIBUTE, $html, $found);

        $names = preg_split('/\s+/', implode(' ', $found[1]), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique($names));
    }

    /**
     * The hosts the stylesheet would load from, each once.
     *
     * @param  string  $css
     * @return list<string>
     */
    public function outsideHosts(string $css): array
    {
        try {
            $pieces = new CssTokenizer()->pieces($css);
        } catch (ScreenNotShown) {
            return [];
        }

        $hosts = [];

        foreach ($this->addressesIn($pieces) as $address) {
            $host = parse_url($address, PHP_URL_HOST);

            if (is_string($host)) {
                $hosts[$host] = true;
            }
        }

        return array_map(strval(...), array_keys($hosts));
    }

    /**
     * The text of each url(), and of each text in the pieces that names a host.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<string>
     */
    private function addressesIn(array $pieces): array
    {
        $addresses = [];

        foreach ($pieces as $piece) {
            if (in_array($piece->type, [CssType::Url, CssType::BadUrl, CssType::Text], true)) {
                $addresses[] = $piece->value;
            }

            array_push($addresses, ...$this->addressesIn($piece->inside));
        }

        return $addresses;
    }
}
