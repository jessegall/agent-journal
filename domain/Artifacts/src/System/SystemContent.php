<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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

    private const string CLASS_NAME = '/\A[A-Za-z_][A-Za-z0-9_-]{0,63}\z/';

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
     * The pieces of the stylesheet; none when it has too many or stands too deep to be read.
     *
     * @param  string  $css
     * @return Option<list<CssPiece>>
     */
    public function piecesOf(string $css): Option
    {
        try {
            return new Some(new CssTokenizer()->pieces($css));
        } catch (ScreenNotShown) {
            return new None();
        }
    }

    /**
     * The names of the classes the stylesheet styles, each once.
     *
     * @param  string  $css
     * @return list<string>
     */
    public function classesOf(string $css): array
    {
        $names = [];

        foreach ($this->piecesOf($css) as $pieces) {
            $this->collectClasses($pieces, $names);
        }

        return array_map(strval(...), array_keys($names));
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
     * The hosts the pieces would load from, each once.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<string>
     */
    public function outsideHosts(array $pieces): array
    {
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
     * Adds the classes of each selector, which stands before a block.
     *
     * @param  list<CssPiece>  $pieces
     * @param  array<string, true>  $names
     * @return void
     */
    private function collectClasses(array $pieces, array &$names): void
    {
        $selector = [];

        foreach ($pieces as $piece) {
            if ($piece->type === CssType::Semicolon) {
                $selector = [];
            } elseif ($piece->type === CssType::Curly) {
                $this->collectNamed($selector, $names);
                $this->collectClasses($piece->inside, $names);

                $selector = [];
            } else {
                $selector[] = $piece;
            }
        }
    }

    /**
     * Adds each name that follows a dot, also inside `:not()` and the like.
     *
     * @param  list<CssPiece>  $selector
     * @param  array<string, true>  $names
     * @return void
     */
    private function collectNamed(array $selector, array &$names): void
    {
        $isAfterDot = false;

        foreach ($selector as $piece) {
            if ($isAfterDot && $piece->type === CssType::Ident && preg_match(self::CLASS_NAME, $piece->value) === 1) {
                $names[$piece->value] = true;
            }

            $isAfterDot = $piece->isDelim('.');

            if ($piece->inside !== []) {
                $this->collectNamed($piece->inside, $names);
            }
        }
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
