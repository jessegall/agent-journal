<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

/**
 * The command of a check as the shell file its container runs. The token of a secret becomes a read of the file with its
 * value, so the value stands in no command and no quote in it can end the text around it.
 */
final readonly class CheckScript
{
    /**
     * The folder in the container that holds the file and the secrets.
     */
    public const string FOLDER = '/check';

    /**
     * The token of a secret, with its id.
     */
    private const string TOKEN = '/\G\[\[secret:([0-9a-z]{26})]]/';

    public function __construct(private string $command) {}

    /**
     * The ids of the secrets the command names, once each.
     *
     * @return list<string>
     */
    public function secretIds(): array
    {
        preg_match_all('/\[\[secret:([0-9a-z]{26})]]/', $this->command, $tokens);

        return array_values(array_unique($tokens[1]));
    }

    /**
     * The shell file, with each token read from its file as the quotes around it need.
     */
    public function source(): string
    {
        $source = '';
        $quote = '';

        for ($at = 0; $at < strlen($this->command); $at++) {
            if (preg_match(self::TOKEN, $this->command, $token, 0, $at) === 1) {
                $source .= self::readOf($token[1], $quote);
                $at += strlen($token[0]) - 1;

                continue;
            }

            $character = $this->command[$at];

            if ($character === '\\' && $quote !== "'") {
                $source .= substr($this->command, $at, 2);
                $at++;

                continue;
            }

            $quote = self::quoteAfter($character, $quote);
            $source .= $character;
        }

        return $source;
    }

    /**
     * What the command printed, with the token back in the place of each value and of each longer line of one.
     *
     * @param  string  $output
     * @param  array<string, string>  $values
     * @return string
     */
    public static function masked(string $output, array $values): string
    {
        $tokens = [];

        foreach ($values as $id => $value) {
            foreach ([$value, trim($value), ...explode("\n", $value)] as $part) {
                if (strlen(trim($part)) >= 6) {
                    $tokens[$part] = "[[secret:{$id}]]";
                }
            }
        }

        return $tokens === [] ? $output : strtr($output, $tokens);
    }

    /**
     * The words that read the value from its file.
     */
    private static function readOf(string $id, string $quote): string
    {
        $read = '$(cat '.self::FOLDER."/secrets/{$id})";

        return match ($quote) {
            '"' => $read,
            "'" => "'\"{$read}\"'",
            default => "\"{$read}\"",
        };
    }

    /**
     * The quote the text stands in after the character.
     */
    private static function quoteAfter(string $character, string $quote): string
    {
        if ($character !== '"' && $character !== "'") {
            return $quote;
        }

        return match ($quote) {
            '' => $character,
            $character => '',
            default => $quote,
        };
    }
}
