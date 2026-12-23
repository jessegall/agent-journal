<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts;

use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\ArgumentCursor;

/**
 * A program that runs a script: which options hold the script itself, and which take a value of their own.
 */
enum Interpreter: string
{
    case Php = 'php';
    case Python = 'python';
    case Node = 'node';
    case Bun = 'bun';
    case Ruby = 'ruby';
    case Perl = 'perl';
    case Lua = 'lua';
    case R = 'Rscript';
    case AppleScript = 'osascript';
    case Sh = 'sh';
    case Dash = 'dash';
    case Bash = 'bash';
    case Zsh = 'zsh';

    /**
     * A program under the name of its version, such as python3.12.
     */
    private const string VERSION = '/[\d.]+$/';

    /**
     * The interpreter the program is, whatever its folder and version; none for any other program.
     *
     * @param  string  $program
     * @return Option<self>
     */
    public static function named(string $program): Option
    {
        $name = (string) preg_replace(self::VERSION, '', basename($program));

        return Option::fromValue(self::tryFrom($name));
    }

    /**
     * Whether it runs shell lines.
     */
    public function isShell(): bool
    {
        return match ($this) {
            self::Sh, self::Dash, self::Bash, self::Zsh => true,
            default => false,
        };
    }

    /**
     * Whether the argument after the option is the script itself, such as -c and, of a shell, -lc.
     */
    public function takesScriptAfter(string $option): bool
    {
        if ($this->isShell()) {
            return preg_match('/^-[a-z]*c$/', $option) === 1;
        }

        return in_array($option, $this->scriptOptions(), true);
    }

    /**
     * Whether the option names a module to run in place of a script.
     */
    public function runsModuleWith(string $option): bool
    {
        return $this === self::Python && $option === '-m';
    }

    /**
     * Moves the cursor past an option, with the value it takes.
     */
    public function passOption(ArgumentCursor $cursor): void
    {
        $count = $cursor->isAt(...$this->valueOptions()) ? 2 : 1;

        $cursor->advance($count);
    }

    /**
     * The options the script itself follows.
     *
     * @return list<string>
     */
    private function scriptOptions(): array
    {
        return match ($this) {
            self::Php => ['-r'],
            self::Python => ['-c'],
            self::Node, self::Bun => ['-e', '-p', '--eval', '--print'],
            self::Perl => ['-e', '-E'],
            default => ['-e'],
        };
    }

    /**
     * The options that take the next argument as their value.
     *
     * @return list<string>
     */
    private function valueOptions(): array
    {
        return match ($this) {
            self::Php => ['-d', '-c', '-z'],
            self::Python => ['-X', '-W'],
            self::Node, self::Bun => ['-r', '--require', '--import', '--loader'],
            self::Ruby => ['-r', '-I'],
            default => ['-o', '-I'],
        };
    }
}
