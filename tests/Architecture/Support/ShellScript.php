<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * One of the project's shell scripts: the names it declares, which the names test judges with every other name of the
 * project, and the faults of the shell standard.
 */
final class ShellScript
{
    private const array SKIPPED_FOLDERS = [
        'vendor',
        'node_modules',
        '.git',
        '.journal',
        'storage',
        'images',
        'testdata',
    ];

    private const string NAME = '[A-Za-z_][A-Za-z0-9_]*';

    private const string STATEMENT_START = '(?:^|[;{(]|&&|\|\||\bthen\b|\bdo\b|\belse\b)\s*';

    /**
     * Refuses a value that is set for the one command written behind it, as in HOME=/tmp git status.
     */
    private const string NOT_A_COMMAND_SETTING = '(?![^\s;&|()]*\s+(?![A-Za-z_0-9]+=)[\w.\/"$])';

    /**
     * A call of a function of the project, whose name has two words or more, where a statement may start.
     */
    private const string FUNCTION_CALL = '/(?:^|[;{(|!]|&&|\b(?:then|do|else|if|while|until)\b)\s*([a-z]+(?:_[a-z0-9]+)+)(?=[\s);]|$)/m';

    /**
     * The words of a case's arm, which run nothing.
     */
    private const string CASE_ARM = '/^\s*[^\s|()]+(?:\s*\|\s*[^\s|()]+)*\)/m';

    private const array DIFFERENT_LANGUAGES = ['python3 -c', 'python -c', 'php -r', 'node -e', 'perl -e'];

    private const array SENTENCE_WORDS = ['the', 'a', 'an', 'its', 'that', 'which'];

    private const int COMMENT_LINE_LIMIT = 3;

    /**
     * A sum of a script, whose names are variables.
     */
    private const string SUM = '/\$\(\([^()]*\)\)/';

    private const string MAIN_CALL = 'main "$@"';

    /**
     * @param  string  $path
     * @param  list<string>  $lines
     */
    private function __construct(public readonly string $path, private readonly array $lines) {}

    /**
     * Every shell script under the paths: a file named .sh or one whose first line names sh or bash.
     *
     * @param  list<string>  $paths
     * @return list<self>
     */
    public static function under(array $paths): array
    {
        $scripts = [];

        foreach ($paths as $path) {
            foreach (self::filesUnder($path) as $file) {
                if (self::isShell($file)) {
                    $scripts[] = self::fromCode($file, (string) file_get_contents($file));
                }
            }
        }

        usort($scripts, fn (self $one, self $other): int => $one->path <=> $other->path);

        return $scripts;
    }

    /**
     * The script a file's code holds, or none when it is no shell script.
     */
    public static function inCode(string $path, string $code): self|null
    {
        $firstLine = strtok($code, "\n");
        $isShell = str_ends_with($path, '.sh') || self::namesShell((string) $firstLine);

        if ($isShell) {
            return self::fromCode($path, $code);
        }

        return null;
    }

    /**
     * @return list<string> each as "type<TAB>name"
     */
    public function names(): array
    {
        $names = [];

        foreach ($this->functions() as $function => $body) {
            $names[] = "function\t{$function}";
        }

        foreach ($this->lines as $line) {
            foreach (self::assignedIn($line) as $variable) {
                $names[] = "variable\t{$variable}";
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Each command of the script, its continued lines joined, with the line it starts on and the text of the step it
     * stands in; a command outside every step stands in itself.
     *
     * @return list<array{int, string, string}>
     */
    public function commands(): array
    {
        $commands = [];
        $command = '';
        $start = 0;

        foreach ($this->lines as $index => $line) {
            $trimmed = trim($line);

            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $start = $command === '' ? $index + 1 : $start;
            $command = trim($command.' '.rtrim($trimmed, '\\'));

            if (str_ends_with($trimmed, '\\')) {
                continue;
            }

            $commands[] = [$start, $command, $this->stepAround($this->lines[$start - 1], $command)];
            $command = '';
        }

        return $commands;
    }

    /**
     * The text of the function that holds the line, or the command itself for a line outside every function.
     */
    private function stepAround(string $line, string $command): string
    {
        $body = array_find($this->functions(), static fn (array $lines): bool => in_array($line, $lines, true));

        return $body === null ? $command : implode("\n", $body);
    }

    /**
     * The functions the script declares, by their names.
     *
     * @return list<string>
     */
    public function declaredFunctions(): array
    {
        preg_match_all('/^\s*('.self::NAME.')\(\)\s*[{(]/m', implode("\n", $this->lines), $declared);

        return $declared[1];
    }

    /**
     * The functions of the project the script calls, each once.
     *
     * @return list<string>
     */
    public function calledFunctions(): array
    {
        $code = (string) preg_replace([self::CASE_ARM, self::SUM], '', $this->codeWithoutTexts());

        preg_match_all(self::FUNCTION_CALL, $code, $called);

        return array_values(array_unique($called[1]));
    }

    /**
     * @return list<string> what the script does that the standard does not allow
     */
    public function faults(): array
    {
        return [
            ...$this->shapeFaults(),
            ...$this->commentFaults(),
            ...$this->languageFaults(),
            ...$this->outputFaults(),
            ...$this->temporaryFileFaults(),
            ...$this->functionFaults(),
        ];
    }

    /**
     * @return list<string>
     */
    private function shapeFaults(): array
    {
        if ($this->isLibrary()) {
            return [];
        }

        $faults = [];

        if (! isset($this->functions()['main'])) {
            $faults[] = 'has no main function';
        }

        if (trim((string) array_last($this->lines)) !== self::MAIN_CALL) {
            $faults[] = 'does not end with '.self::MAIN_CALL;
        }

        return $faults;
    }

    /**
     * @return list<string>
     */
    private function commentFaults(): array
    {
        $faults = [];
        $run = 0;

        foreach ($this->lines as $index => $line) {
            $isComment = $index > 0 && str_starts_with(ltrim($line), '#');
            $run = $isComment ? $run + 1 : 0;

            if ($run === self::COMMENT_LINE_LIMIT + 1) {
                $faults[] = 'line '.($index + 1).': a comment longer than '.self::COMMENT_LINE_LIMIT.' lines';
            }
        }

        return $faults;
    }

    /**
     * @return list<string>
     */
    private function languageFaults(): array
    {
        $faults = [];

        foreach ($this->lines as $index => $line) {
            foreach (self::DIFFERENT_LANGUAGES as $language) {
                if (str_contains($line, $language) && ! str_starts_with(ltrim($line), '#')) {
                    $faults[] = 'line '.($index + 1).": {$language} holds another language; make it a file";
                }
            }
        }

        return $faults;
    }

    /**
     * @return list<string>
     */
    private function outputFaults(): array
    {
        $faults = [];
        $command = '';
        $lineNumber = 0;

        foreach ($this->lines as $index => $line) {
            $trimmed = trim($line);

            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if ($command === '') {
                $lineNumber = $index + 1;
            }

            $command = trim($command.' '.rtrim($trimmed, '\\'));

            if (str_ends_with($trimmed, '\\') || str_ends_with($trimmed, '|')) {
                continue;
            }

            if (self::pipesGitIntoQuietGrep($command)) {
                $faults[] = "line {$lineNumber}: check Git's status before searching its output";
            }

            if (self::pipesJqIntoEarlyReader($command)) {
                $faults[] = "line {$lineNumber}: jq's reader may end before jq does; take the first line in jq, with first(...)";
            }

            if (self::substitutesJson($command)) {
                $faults[] = "line {$lineNumber}: use a JSON encoder instead of text substitution";
            }

            $command = '';
        }

        return $faults;
    }

    /**
     * The temporary files made without a path: a Mac makes those beside the folder TMPDIR names, where nothing removes them.
     *
     * @return list<string>
     */
    private function temporaryFileFaults(): array
    {
        $faults = [];

        foreach ($this->lines as $index => $line) {
            if (preg_match('/\bmktemp(?:\s+-[a-z]+)*\s*(?:[);|&]|$)/', $line) === 1 && ! str_starts_with(ltrim($line), '#')) {
                $faults[] = 'line '.($index + 1).': name the temporary file under TMPDIR: mktemp "${TMPDIR:-/tmp}/journal.XXXXXX"';
            }
        }

        return $faults;
    }

    /**
     * @param  string  $command
     * @return bool
     */
    private static function pipesGitIntoQuietGrep(string $command): bool
    {
        $code = self::withoutQuotes($command);
        $gitPipe = self::STATEMENT_START.'(?:command\s+)?git\s+[^;|&]+\|(?:\s*[^;|&]+\|)*\s*grep';
        $quiet = '\h+[^;|&]*?(?<!\S)(?:-[A-Za-z]*q[A-Za-z]*|--quiet|--silent)(?!\S)';

        return preg_match('~'.$gitPipe.$quiet.'~', $code) === 1;
    }

    /**
     * Whether jq writes into a reader that can end before it: head, read, or a grep that stops at a match.
     */
    private static function pipesJqIntoEarlyReader(string $command): bool
    {
        $code = self::withoutQuotes($command);
        $jqPipe = '\bjq\b(?:[^;|&()]|>&|\|(?!\|))*?\|(?!\|)\h*';
        $reader = '(?:head\b|(?:\{\h*)?(?:IFS=\S*\h+)?read\b|grep\h+(?:-\S+\h+)*?(?:-[A-Za-z]*[qm]|--quiet|--max-count))';

        return preg_match('~'.$jqPipe.$reader.'~', $code) === 1;
    }

    /**
     * @param  string  $command
     * @return bool
     */
    private static function substitutesJson(string $command): bool
    {
        $template = <<<'PATTERN'
~\b(?:fill_template\s|sed\s+(?:-\S+\s+)*['"]s[^\w\s])~
PATTERN;

        if (str_contains($command, '.json') && preg_match($template, $command) === 1) {
            return true;
        }

        $expandedObject = <<<'PATTERN'
~'[^']*'(*SKIP)(*F)|"\{\h*\\"[\w-]+\\"\h*:(?:\\.|[^"\\])*?\$(?=[a-zA-Z_{(0-9?@*#!$-])~
PATTERN;

        if (preg_match($expandedObject, $command) === 1) {
            return true;
        }

        $literal = <<<'PATTERN'
~\b(?:printf|echo|cat)\s.*\{\s*(?:\\)?"[\w-]+(?:\\)?"\s*:~
PATTERN;

        if (preg_match($literal, $command) !== 1) {
            return false;
        }

        $arguments = preg_split('/\s+>>?/', $command, 2)[0] ?? $command;
        $expandable = (string) preg_replace("~'[^']*'~", '', $arguments);
        $expansions = str_replace('\$', '', $expandable);

        return preg_match('/\{\{[a-zA-Z_]\w*\}\}|\{[^}]*%[sd]/', $arguments) === 1
            || preg_match('/\$(?:[a-zA-Z_{(0-9?@*])/', $expansions) === 1;
    }

    /**
     * @return list<string>
     */
    private function functionFaults(): array
    {
        $faults = [];
        $main = [];

        foreach ($this->functions()['main'] ?? [] as $line) {
            foreach (self::assignedIn($line) as $name) {
                if ($name === strtoupper($name)) {
                    $main[] = $name;
                }
            }
        }

        foreach ($this->functions() as $function => $body) {
            $words = explode('_', $function);

            if (preg_match('/^[a-z][a-z0-9_]*$/', $function) !== 1 || array_intersect($words, self::SENTENCE_WORDS) !== []) {
                $faults[] = "{$function}: name it verb_noun, in lower case, with no articles";
            }

            if ($function === 'main') {
                continue;
            }

            $local = [];

            foreach ($body as $line) {
                if (preg_match('/^\s*local\s+(.*)$/', $line, $declared) === 1) {
                    preg_match_all('/(?:^|\s)('.self::NAME.')(?==|\s|$)/', $declared[1], $found);

                    $local = [...$local, ...$found[1]];

                    continue;
                }

                foreach (array_diff(self::assignedIn($line), $local, $main, $this->resultsIn($line)) as $variable) {
                    $faults[] = "{$function}: sets {$variable}, which is not local; declare it local or set it in main";
                }
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * The variables a step of a library gives its result back in, which has no main to set them: each is written in capitals.
     *
     * @param  string  $line
     * @return list<string>
     */
    private function resultsIn(string $line): array
    {
        if (! $this->isLibrary()) {
            return [];
        }

        return array_values(array_filter(
            self::assignedIn($line),
            static fn (string $name): bool => $name === strtoupper($name),
        ));
    }

    /**
     * Each function with the lines of its body.
     *
     * @return array<string, list<string>>
     */
    private function functions(): array
    {
        $functions = [];
        $current = null;

        foreach ($this->lines as $line) {
            if (preg_match('/^('.self::NAME.')\(\)\s*\{/', $line, $opened) === 1) {
                $current = $opened[1];

                $functions[$current] = [];

                continue;
            }

            if ($line === '}') {
                $current = null;

                continue;
            }

            if ($current !== null) {
                $functions[$current][] = $line;
            }
        }

        return $functions;
    }

    /**
     * The variables a line sets: by assignment, as a loop's variable, or as what read fills. One set for a single command
     * (HOME=/tmp git status) or exported for the programs the script starts is left out.
     *
     * @param  string  $line
     * @return list<string>
     */
    private static function assignedIn(string $line): array
    {
        if (str_starts_with(ltrim($line), '#')) {
            return [];
        }

        // Quoted text is words, not code: a "for" in a message names no loop variable.
        $line = self::withoutQuotes($line);
        $names = [];

        preg_match_all('/'.self::STATEMENT_START.'(?:local\s+|readonly\s+)?('.self::NAME.')='.self::NOT_A_COMMAND_SETTING.'/', $line, $assigned);
        preg_match_all('/\bfor\s+('.self::NAME.')\b/', $line, $looped);

        $names = [...$assigned[1], ...$looped[1]];

        if (preg_match('/\bread\s+(?:-[a-z]+\s+)*((?:'.self::NAME.'\s*)+);?\s*(?:do)?$/', $line, $read) === 1) {
            $names = [...$names, ...preg_split('/\s+/', trim($read[1])) ?: []];
        }

        return array_values(array_unique(array_diff($names, ['do', 'IFS'])));
    }

    /**
     * @param  string  $line
     * @return string
     */
    private static function withoutQuotes(string $line): string
    {
        return (string) preg_replace('/"(?:[^"\\\\]|\\\\.)*"|\'[^\']*\'/', '""', $line);
    }

    /**
     * The script without its comments and quoted texts, with what a quoted text runs in $( ) kept.
     */
    private function codeWithoutTexts(): string
    {
        $pieces = preg_split('/(\\\\.|\$\(|["\'()\n]|(?<=\s)#|^#)/s', implode("\n", $this->lines), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $code = '';
        $quotes = [''];

        foreach ($pieces as $piece) {
            $quote = array_last($quotes);
            $isText = $quote === "'" || $quote === '#' || ($quote === '"' && $piece !== '$(');

            match (true) {
                $piece === $quote, $quote === '#' && $piece === "\n", $quote === ')' && $piece === ')' => array_pop($quotes),
                $isText => null,
                $piece === '$(' || $piece === '(' => $quotes[] = ')',
                in_array($piece, ['"', "'", '#'], true) => $quotes[] = $piece,
                default => null,
            };

            if (! $isText || $piece === "\n") {
                $code .= $piece === "\\\n" ? ' ' : $piece;
            }
        }

        return $code;
    }

    /**
     * A file named .sh, or one whose first line names sh or bash.
     */
    private static function isShell(string $file): bool
    {
        if (str_ends_with($file, '.sh')) {
            return true;
        }

        $opened = fopen($file, 'r');
        $firstLine = $opened === false ? '' : (string) fgets($opened, 128);

        return self::namesShell($firstLine);
    }

    /**
     * Whether a file's first line runs it with sh or bash.
     */
    private static function namesShell(string $firstLine): bool
    {
        return preg_match('/^#!.*\b(sh|bash)\b/', $firstLine) === 1;
    }

    /**
     * @param  string  $path
     * @param  string  $code
     * @return self
     */
    private static function fromCode(string $path, string $code): self
    {
        return new self($path, explode("\n", rtrim($code, "\n")));
    }

    /**
     * @return bool
     */
    private function isLibrary(): bool
    {
        return str_contains($this->path, '/lib/');
    }

    /**
     * @param  string  $path
     * @return list<string>
     */
    private static function filesUnder(string $path): array
    {
        if (is_file($path)) {
            return [$path];
        }

        if (! is_dir($path)) {
            return [];
        }

        $files = [];

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || in_array($entry, self::SKIPPED_FOLDERS, true)) {
                continue;
            }

            $files = [...$files, ...self::filesUnder("{$path}/{$entry}")];
        }

        return $files;
    }
}
