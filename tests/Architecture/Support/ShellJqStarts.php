<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The places where a shell script starts jq without the setting that gives it no home folder, so that jq reads no file
 * of a home folder. Comments, quoted texts and heredoc bodies start nothing, except what they run in $( ).
 */
final class ShellJqStarts
{
    public const string SETTING = 'HOME=/dev/null';

    /**
     * The folders and files of the project that hold the scripts that ship.
     */
    public const array SHIPPED = ['.docker', 'app', 'domain', 'installer', 'resources', 'scripts', 'install.sh', 'update.sh', 'extensions.sh'];

    /**
     * The words after which the next word is a command too.
     */
    private const array KEYWORDS = ['if', 'then', 'else', 'elif', 'do', 'while', 'until', '!', '{', 'time'];

    /**
     * The commands that run the command written behind them.
     */
    private const array RUNNERS = ['exec', 'env', 'command', 'xargs', 'nohup'];

    private const string ASSIGNMENT = '/^[A-Za-z_][A-Za-z0-9_]*\+?=/';

    private const string HEREDOC = '/\G<<(-?)\h*(\\\\?["\']?)([A-Za-z_][A-Za-z0-9_]*)["\']?/';

    private int $at = 0;

    /**
     * @var list<int>
     */
    private array $found = [];

    /**
     * @var list<array{end: string, isPlain: bool}>
     */
    private array $heredocs = [];

    private function __construct(private readonly string $code) {}

    /**
     * Where in the code a command that starts jq without the setting begins, as offsets.
     *
     * @return list<int>
     */
    public static function withoutSetting(string $code): array
    {
        $scan = new self($code);

        $scan->readCommands('');

        return $scan->found;
    }

    /**
     * Reads commands up to the sign that closes them, which is empty for a whole script.
     */
    private function readCommands(string $closer): void
    {
        $word = null;
        $start = null;
        $isCommand = true;
        $isSet = false;
        $runner = false;
        $cases = 0;
        $length = strlen($this->code);

        while ($this->at <= $length) {
            $sign = $this->at < $length ? $this->code[$this->at] : "\n";

            if (! str_contains(" \t\n;&|()<>", $sign) && ! ($sign === '`' && $closer === '`')) {
                if ($sign === '#' && $word === null) {
                    $this->at += strcspn($this->code, "\n", $this->at);

                    continue;
                }

                if ($sign === '\\' && ($this->code[$this->at + 1] ?? '') === "\n") {
                    $this->at += 2;

                    continue;
                }

                $word ??= $this->at;

                $this->readPart();

                continue;
            }

            if ($word !== null) {
                $text = str_replace(['"', "'"], '', substr($this->code, $word, $this->at - $word));
                $word = null;

                if ($text === 'case' && $isCommand) {
                    $cases++;
                } elseif ($text === 'esac') {
                    $cases = max(0, $cases - 1);
                }

                if ($isCommand) {
                    if (in_array($text, self::KEYWORDS, true)) {
                        $start = null;
                    } elseif (preg_match(self::ASSIGNMENT, $text) === 1) {
                        $start ??= $this->at - strlen($text);
                        $isSet = $isSet || $text === self::SETTING;
                    } elseif (in_array($text, self::RUNNERS, true)) {
                        $start ??= $this->at - strlen($text);
                        $runner = true;
                    } elseif (! ($runner && $text !== '-v' && str_starts_with($text, '-'))) {
                        $isCommand = false;

                        if (! $isSet && ($text === 'jq' || str_ends_with($text, '/jq'))) {
                            $this->found[] = $start ?? $this->startOfWordEndingAt($this->at);
                        }
                    }
                }
            }

            $this->at++;

            if ($sign === $closer && ! ($sign === ')' && $cases > 0)) {
                return;
            }

            if ($sign === '(') {
                $this->readCommands(')');
                $isCommand = false;

                continue;
            }

            if ($sign === "\n") {
                $this->readHeredocs();
            }

            if (str_contains("\n;&|)", $sign)) {
                [$start, $isCommand, $isSet, $runner] = [null, true, false, false];
            }

            if ($sign === '<' && preg_match(self::HEREDOC, $this->code, $opened, 0, $this->at - 1) === 1) {
                $this->heredocs[] = ['end' => $opened[3], 'isPlain' => $opened[2] === ''];
                $this->at += strlen($opened[0]) - 1;
            }
        }
    }

    /**
     * Where the word that ends at the offset begins.
     */
    private function startOfWordEndingAt(int $end): int
    {
        $before = substr($this->code, 0, $end);
        preg_match('/[^\s;&|()<>]*$/', $before, $last);

        return $end - strlen($last[0] ?? '');
    }

    /**
     * Passes one sign of a word, with all that a quote or $ holds.
     */
    private function readPart(): void
    {
        $sign = $this->code[$this->at];

        if ($sign === '\\') {
            $this->at += 2;

            return;
        }

        if ($sign === "'") {
            $this->at += strcspn($this->code, "'", $this->at + 1) + 2;

            return;
        }

        $this->at++;

        match ($sign) {
            '"' => $this->readText('"'),
            '`' => $this->readCommands('`'),
            '$' => $this->readExpansion(),
            default => null,
        };
    }

    /**
     * Passes what follows a $: a command, a sum or a variable with its default.
     */
    private function readExpansion(): void
    {
        $sign = $this->code[$this->at] ?? '';

        if ($sign === '{') {
            $this->at++;
            $this->readText('}');
        } elseif (substr($this->code, $this->at, 2) === '((') {
            $this->at += 2;
            $this->readText(')');
            $this->at++;
        } elseif ($sign === '(') {
            $this->at++;
            $this->readCommands(')');
        }
    }

    /**
     * Passes a text up to the sign that closes it, reading the commands it runs.
     */
    private function readText(string $closer): void
    {
        $length = strlen($this->code);

        while ($this->at < $length && $this->code[$this->at] !== $closer) {
            $sign = $this->code[$this->at];

            if ($closer !== '"' && ($sign === "'" || $sign === '"')) {
                $this->readPart();
            } elseif ($sign === '\\') {
                $this->at += 2;
            } elseif ($sign === '$' || $sign === '`') {
                $this->readPart();
            } else {
                $this->at++;
            }
        }

        $this->at++;
    }

    /**
     * Passes the bodies of the heredocs the line before opened.
     */
    private function readHeredocs(): void
    {
        $opened = $this->heredocs;
        $this->heredocs = [];
        $length = strlen($this->code);

        foreach ($opened as $heredoc) {
            while ($this->at < $length) {
                $lineEnd = $this->at + strcspn($this->code, "\n", $this->at);

                if (ltrim(substr($this->code, $this->at, $lineEnd - $this->at), "\t") === $heredoc['end']) {
                    $this->at = $lineEnd + 1;

                    break;
                }

                while ($heredoc['isPlain'] && $this->at < $lineEnd) {
                    if ($this->code[$this->at] === '$') {
                        $this->readPart();
                    } else {
                        $this->at++;
                    }
                }

                $this->at = max($this->at, $lineEnd) + 1;
            }
        }
    }
}
