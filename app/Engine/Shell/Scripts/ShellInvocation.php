<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\ArgumentCursor;
use App\Engine\Shell\Parsing\Dto\Argument;

/**
 * The command a segment runs in the end, without the wrappers before it such as sudo or docker exec.
 */
final readonly class ShellInvocation
{
    /**
     * @param  string  $program  as it is written, with its folder
     * @param  list<Argument>  $arguments
     * @param  bool  $isInContainer
     */
    public function __construct(
        public string $program,
        public array $arguments,
        public bool $isInContainer,
    ) {}

    /**
     * What the command runs a script with; none when it is no interpreter.
     *
     * @return Option<Interpreter>
     */
    public function interpreter(): Option
    {
        return Interpreter::named($this->program);
    }

    /**
     * Whether the program is a file named by its path.
     */
    public function isPath(): bool
    {
        return str_contains($this->program, '/');
    }

    /**
     * The argument that holds the script an interpreter is given on its line, such as after -c; none without one.
     *
     * @return Option<Argument>
     */
    public function inlineScript(): Option
    {
        foreach ($this->interpreter() as $interpreter) {
            $cursor = $this->cursorAtScript($interpreter);
            $isInline = $cursor->text()->filter($interpreter->takesScriptAfter(...))->isDefined();

            if ($isInline) {
                return Option::fromArraysValue($cursor->rest(), 1);
            }
        }

        return new None();
    }

    /**
     * The file an interpreter is given; none for one that reads its script elsewhere.
     *
     * @return Option<string>
     */
    public function scriptFile(): Option
    {
        foreach ($this->interpreter() as $interpreter) {
            $cursor = $this->cursorAtScript($interpreter);

            return $cursor->text()->filter(static fn (string $text): bool => $text !== '-' && ! $cursor->isAtOption());
        }

        return new None();
    }

    /**
     * Whether an interpreter is given no script on its line, so it runs what it reads from its input.
     */
    public function readsScriptFromInput(): bool
    {
        foreach ($this->interpreter() as $interpreter) {
            $cursor = $this->cursorAtScript($interpreter);

            return $cursor->isAtEnd() || $cursor->isAt('-');
        }

        return false;
    }

    /**
     * The folder the commands after this one run in.
     *
     * @param  Option<string>  $folder  the one this command runs in
     * @return Option<string>
     */
    public function folderAfter(Option $folder = new None()): Option
    {
        if ($this->program !== 'cd') {
            return $folder;
        }

        return new ArgumentCursor($this->arguments)->text()
            ->map(ScriptPath::from(?, $folder))
            ->orElse($folder);
    }

    /**
     * A cursor at the argument that is or announces the script, past the options before it.
     */
    private function cursorAtScript(Interpreter $interpreter): ArgumentCursor
    {
        $cursor = new ArgumentCursor($this->arguments);

        while ($cursor->isAtOption() && $cursor->text()->filter(self::isScriptOption($interpreter, ?))->isEmpty()) {
            $interpreter->passOption($cursor);
        }

        return $cursor;
    }

    /**
     * Whether an option supplies a program or selects a module.
     */
    private static function isScriptOption(Interpreter $interpreter, string $option): bool
    {
        return $interpreter->takesScriptAfter($option) || $interpreter->runsModuleWith($option);
    }
}
