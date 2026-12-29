<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Options\Option;

/**
 * The command of a check as its container runs it. The token of a secret becomes a read of the file with its value, so the
 * value stands in no command and no quote in it can end the text around it.
 */
final readonly class CheckScript
{
    /**
     * The folder in the container that holds the secrets.
     */
    public const string FOLDER = '/check';

    /**
     * @param  string  $command
     * @param  array<string, string>  $tokens  the tokens of secrets in the command, with the id of its secret
     */
    public function __construct(private string $command, private array $tokens) {}

    /**
     * The ids of the secrets the command names, once each.
     *
     * @return list<string>
     */
    public function secretIds(): array
    {
        return array_values($this->tokens);
    }

    /**
     * The shell text, with each token read from its file as the quotes around it need.
     */
    public function source(): string
    {
        $source = '';
        $quote = '';

        for ($at = 0; $at < strlen($this->command); $at++) {
            foreach ($this->tokenAt($at) as $token) {
                $source .= self::readOf($this->tokens[$token], $quote);
                $at += strlen($token) - 1;

                continue 2;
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
     * @param  array<string, string>  $values  the value of each secret the command names, by its id
     * @return string
     */
    public function masked(string $output, array $values): string
    {
        $masks = [];

        foreach ($this->tokens as $token => $id) {
            $value = $values[$id];

            foreach ([$value, trim($value), ...explode("\n", $value)] as $part) {
                if (strlen(trim($part)) >= 6) {
                    $masks[$part] = $token;
                }
            }
        }

        return strtr($output, $masks);
    }

    /**
     * The token that starts at the position of the command.
     *
     * @param  int  $at
     * @return Option<string>
     */
    private function tokenAt(int $at): Option
    {
        $token = array_find(
            array_keys($this->tokens),
            fn (string $token): bool => substr_compare($this->command, $token, $at, strlen($token)) === 0,
        );

        return Option::fromValue($token);
    }

    /**
     * The words that read the value from its file.
     */
    private static function readOf(string $id, string $quote): string
    {
        $read = __('automation.check_script.read_of.read', [
            'folder' => self::FOLDER,
            'id' => $id,
        ]);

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
