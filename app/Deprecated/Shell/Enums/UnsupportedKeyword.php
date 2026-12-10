<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * A shell keyword that opens a construct the grammar does not support, with the word that closes it.
 *
 * @deprecated
 */
enum UnsupportedKeyword: string
{
    case If = 'if';
    case While = 'while';
    case Until = 'until';
    case For = 'for';
    case Select = 'select';
    case Case = 'case';
    case Coproc = 'coproc';

    /**
     * Whether the word at the cursor is one of these keywords.
     */
    public static function startsAt(TokenCursor $cursor): bool
    {
        $keywords = array_column(self::cases(), 'value');

        return in_array($cursor->currentLiteral(), $keywords, true);
    }

    /**
     * The keyword at the cursor; the caller has checked startsAt first.
     *
     * @throws ShellGrammarStopped when the word at the cursor is no such keyword
     */
    public static function at(TokenCursor $cursor): self
    {
        foreach (self::cases() as $keyword) {
            if (self::matchesKeyword($keyword, $cursor)) {
                return $keyword;
            }
        }

        throw $cursor->stoppedWith(AgentText::of('core.shell.keyword_missing'));
    }

    /**
     * The word that closes the construct, or null for coproc, which runs one command and has none.
     */
    public function closingKeyword(): string|null
    {
        return match ($this) {
            self::If => 'fi',
            self::While, self::Until, self::For, self::Select => 'done',
            self::Case => 'esac',
            self::Coproc => null,
        };
    }

    /**
     * The keywords a terminator closes, so a construct nested in another of its type is counted.
     *
     * @return list<string>
     */
    public static function closedBy(string|null $terminator = null): array
    {
        $keywords = [];

        foreach (self::cases() as $keyword) {
            if (self::closesWith($keyword, $terminator)) {
                $keywords[] = $keyword->value;
            }
        }

        return $keywords;
    }

    private static function matchesKeyword(mixed $keyword, TokenCursor $cursor): bool
    {
        return $keyword->value === $cursor->currentLiteral();
    }

    private static function closesWith(mixed $keyword, string|null $terminator = null): bool
    {
        return $keyword->closingKeyword() === $terminator;
    }
}
