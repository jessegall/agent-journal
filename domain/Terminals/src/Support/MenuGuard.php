<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Domain\Terminals\Dto\TerminalScreen;
use Illuminate\Support\Str;

/**
 * Keeps every menu that allows, signs in, pays, deletes or agrees to something for a person. When in doubt, a person.
 */
final readonly class MenuGuard
{
    /**
     * How the words begin that leave a screen to a person, wherever they stand on it.
     */
    private const array PERSON_WORDS = [
        // Permission and trust.
        'allow', 'permission', 'permit', 'approv', 'trust', 'untrust', 'authori[sz]', 'grant', 'bypass', 'sandbox',
        'full access', 'folder access', 'danger', 'do you want', 'would you like', "don'?t ask", 'hooks?\b', 'execut',
        'run (this|these|the|a|an|it|command)\b', 'install', 'elevat', 'admin', 'sudo', 'risk', 'unsafe', 'desktop',
        // Sign-in.
        'sign(ed)?[ -]?(in|up|out)\b', 'log(ged)?[ -]?(in|out)\b', 'password', 'passcode', 'passphrase', 'api keys?\b',
        'private key', 'secret', 'token\b', 'credential', 'authenticat', 'oauth', 'paste', 'browser',
        'accounts?\b', 'device code', 'verif',
        // Payment.
        'pay(s|ing|ment|ments)?\b', 'purchas', 'buy', 'billing', 'credits?\b', 'subscri', 'upgrad', 'invoice',
        'pric(e|es|ing)\b', 'charg', 'usage limit',
        // Deleting and what cannot be turned back.
        'delet', 'remov', 'eras', 'discard', 'overwrit', 'reset', 'wip(e|es|ing)\b', 'destroy', 'drop\b', 'uninstall',
        'revert', 'undo', 'los(e|es|ing|t)\b', 'purg', 'clear', 'force',
        // Agreements and what leaves the machine.
        'accept', 'agree', 'consent', 'terms\b', 'licen[sc]e', 'privacy', 'shar(e|es|ing)\b', 'upload', 'publish',
        'telemetry',
        // A program that cannot read what a person set.
        'settings error',
    ];

    /**
     * How a line begins that agrees to what the question asks.
     */
    private const string AGREEING = '~^(i|y|yes|yeah|yep|ok|okay|sure|continue|proceed|confirm|accept|agree|approve|'
        .'allow|apply|enable|submit|start|understood|got it)\b~u';

    /**
     * What Escape may do, as the last line says; never that it leaves the program.
     */
    private const string HARMLESS_ESCAPE = '~\besc(ape)?\b(?![^·|•,]*\b(exit|quit|stop)\b)'
        .'[^·|•,]*\b(cancel|back|close|skip|dismiss)\b~u';

    /**
     * A letter of another script, or a sign that does not show, either of which can hide a word.
     */
    private const string UNREADABLE = '~(?![\x{41}-\x{24F}])\p{L}|\p{Cf}~u';

    /**
     * An amount of money.
     */
    private const string MONEY = '~[$€£] ?\d~u';

    /**
     * An address, or a path of several folders, whose words say nothing about the question.
     */
    private const string PLACE = '~(?<!\S)(https?://\S+|(\~|/[\w.-]+)(/[\w.@-]+)+/?)(?!\S)~u';

    /**
     * Whether only a person may answer the screen, whatever its lines say.
     */
    public function leavesToPerson(TerminalScreen $screen): bool
    {
        $lines = count($screen->menu);

        return $lines < 2
            || $lines > TerminalScreen::LINES_LIMIT
            || Str::isMatch(self::UNREADABLE, $screen->text)
            || ! Str::isMatch('~\p{L}{2}~u', implode("\n", $screen->menu))
            || self::namesPersonWord($screen->text);
    }

    /**
     * Whether the line of the menu may be taken: an option that agrees only when nothing of its question is missing, and
     * the last line, which says what the keys do, only for a harmless Escape.
     *
     * @param  list<string>  $menu
     * @param  int  $line
     * @param  bool  $hasWholeQuestion
     * @return bool
     */
    public function permits(array $menu, int $line, bool $hasWholeQuestion): bool
    {
        if ($this->isEscape($menu, $line)) {
            return true;
        }

        return Option::fromArraysValue($menu, $line - 1)
            ->filter(static fn (): bool => $line < count($menu))
            ->map(self::optionIn(...))
            ->filter(static fn (string $option): bool => Str::isMatch('~\p{L}{2}~u', $option))
            ->filterNot(self::namesPersonWord(...))
            ->filter(static fn (string $option): bool => $hasWholeQuestion || ! Str::isMatch(self::AGREEING, $option))
            ->isDefined();
    }

    /**
     * Whether the line is the last one and says that Escape only closes the menu.
     *
     * @param  list<string>  $menu
     * @param  int  $line
     * @return bool
     */
    public function isEscape(array $menu, int $line): bool
    {
        return $line === count($menu) && Str::isMatch(self::HARMLESS_ESCAPE, self::plain($menu[$line - 1]));
    }

    /**
     * The words of an option, without its mark, its number and its tick.
     */
    private static function optionIn(string $line): string
    {
        return (string) preg_replace('~^[^\p{L}\p{N}]*(\d+[.):]\s*)?[^\p{L}\p{N}$€£]*~u', '', self::plain($line));
    }

    /**
     * Whether the text has one of the words that leave it to a person.
     */
    private static function namesPersonWord(string $text): bool
    {
        $pattern = '~\b('.implode('|', self::PERSON_WORDS).')~';

        return Str::isMatch(self::MONEY, $text) || Str::isMatch($pattern, Str::ascii(self::plain($text)));
    }

    /**
     * The text in small letters on one line, without its addresses and paths.
     */
    private static function plain(string $text): string
    {
        $withoutPlaces = (string) preg_replace(self::PLACE, ' ', $text);

        return Str::lower(Str::squish(str_replace('’', "'", $withoutPlaces)));
    }
}
