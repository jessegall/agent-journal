<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Utils\SensitiveTextMasker;
use Illuminate\Support\Str;

/**
 * A screen on which a program waits, as its terminal sent it: every line that shows, and the menu that ends it.
 */
final readonly class TerminalScreen
{
    /**
     * The most lines a menu may have.
     */
    public const int LINES_LIMIT = 20;

    /**
     * The most bytes a terminal may send of a screen.
     */
    private const int BYTES_LIMIT = 100_000;

    /**
     * What a program draws right above a menu it shows over a conversation.
     */
    private const string RULE = '▔▔▔';

    /**
     * @param  string  $name  the digest of the menu as it was sent, which the terminal works out as well
     * @param  list<string>  $menu
     * @param  string  $text  every line that shows, the menu among them
     */
    private function __construct(
        public string $name,
        public array $menu,
        public string $text,
    ) {}

    /**
     * The screen in what a terminal sent, its menu and all of its text, each as base64; none for anything else, also when
     * the text does not end with the menu.
     *
     * @param  string  $sent
     * @return Option<self>
     */
    public static function ofSent(string $sent): Option
    {
        $parts = explode(' ', trim($sent));

        if (strlen($sent) > self::BYTES_LIMIT || count($parts) !== 2) {
            return new None();
        }

        $menu = base64_decode($parts[0], strict: true);
        $text = base64_decode($parts[1], strict: true);

        if (! is_string($menu) || ! is_string($text) || ! self::isText($menu) || ! self::isText($text)
            || ! str_ends_with("\n{$text}", "\n{$menu}")) {
            return new None();
        }

        return new Some(new self(hash('sha256', $parts[0]), explode("\n", $menu), $text));
    }

    /**
     * Whether nothing of the question is missing, as the menu begins right below the rule the program drew. Without that
     * rule its first lines may have left the screen.
     */
    public function hasWholeQuestion(): bool
    {
        $above = Str::beforeLast($this->text, implode("\n", $this->menu));

        return Str::contains(Str::afterLast(rtrim($above, "\n"), "\n"), self::RULE);
    }

    /**
     * The lines of the menu with each key and token masked, as they are kept and given to an agent.
     *
     * @return list<string>
     */
    public function maskedMenu(): array
    {
        return array_map(SensitiveTextMasker::mask(...), $this->menu);
    }

    /**
     * Whether it is readable text.
     */
    private static function isText(string|false $decoded): bool
    {
        return is_string($decoded) && $decoded !== '' && mb_check_encoding($decoded, 'UTF-8');
    }
}
