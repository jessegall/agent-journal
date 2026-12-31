<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use LogicException;

/**
 * The script of a component as its imports, its description and its statements.
 */
final readonly class ComponentScript
{
    private const string SETUP = '~<script setup[^>]*>\n(.*?)</script>~s';

    private const string DIVIDER = '~^// -+\[ [^\]]+ \]-+\n~m';

    private const string DESCRIPTION = '~/\*\*.*?\*/~s';

    private const string TOKEN = '~/\*.*?\*/|//[^\n]*|(?<=[=(,:!&|?\[]\s|[=(,:!&|?\[])/(?![/*])(?:\\\\.|\[(?:\\\\.|[^\]\\\\\n])*\]|[^/\\\\\n\[])+/[a-z]*|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|`(?:\\\\.|[^`\\\\])*`|.~s';

    /**
     * @param  string  $imports  the imports as they are written
     * @param  string  $description  the doc comment of the component
     * @param  list<ScriptStatement>  $statements
     * @param  int  $start  where the script starts in the file
     * @param  int  $end  where it ends
     */
    private function __construct(
        public string $imports,
        public string $description,
        public array $statements,
        public int $start,
        public int $end,
    ) {}

    /**
     * The script of a Vue file; none when it has none that sets the component up.
     */
    public static function of(string $code): self|null
    {
        if (preg_match(self::SETUP, $code, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        [$script, $start] = $match[1];
        $firstLine = substr_count($code, "\n", 0, $start) + 1;
        $end = $start + strlen($script);

        $written = self::statementsIn($script, $firstLine);
        $imports = array_values(array_filter($written, self::isImport(...)));
        $statements = array_values(array_filter($written, static fn (ScriptStatement $statement): bool => ! self::isImport($statement)));
        $documented = array_find($written, self::isDocumented(...)) ?? $statements[0] ?? null;
        $comment = $documented->comment ?? '';

        preg_match(self::DESCRIPTION, $comment, $description);

        return new self(
            implode("\n", array_map(static fn (ScriptStatement $import): string => $import->code, $imports)),
            $description[0] ?? '',
            array_values(array_filter($statements, static fn (ScriptStatement $statement): bool => $statement->code !== '')),
            $start,
            $end,
        );
    }

    /**
     * The script with its statements in their sections, each under its divider.
     */
    public function sorted(): string
    {
        $blocks = array_filter([$this->imports, $this->description]);

        $title = null;

        foreach (ScriptSection::cases() as $section) {
            $statements = array_filter($this->statements, static fn (ScriptStatement $statement): bool => $statement->section === $section);

            if ($statements === []) {
                continue;
            }

            if ($section->title() !== $title) {
                $blocks[] = $section->divider();
            }

            $title = $section->title();

            $blocks[] = self::written(ScriptSection::ordered(array_values($statements)));
        }

        if ($blocks === []) {
            return '';
        }

        return implode("\n\n", $blocks)."\n";
    }

    /**
     * The code of a whole component with its script in sections and no comment but its description and the dividers.
     */
    public static function tidied(string $code): string
    {
        $script = self::of($code);
        $sorted = $script === null ? $code : substr_replace($code, $script->sorted(), $script->start, $script->end - $script->start);
        $start = (int) strpos($sorted, '<template>');
        $template = (string) preg_replace('~^[ \t]*<!--.*?-->[ \t]*\n|<!--.*?-->~ms', '', substr($sorted, $start));

        return substr($sorted, 0, $start).$template;
    }

    /**
     * Each statement that would run before what it uses once the script is sorted, as "name uses other". A composable may
     * call at once what it is handed, so it uses the names in there too.
     *
     * @return list<string>
     */
    public function conflicts(): array
    {
        $conflicts = [];

        foreach ($this->statements as $statement) {
            foreach ($statement->section->runsAtOnce() ? $this->statements : [] as $other) {
                $isLaterSection = $other->section->position() > $statement->section->position() && $other->section->isNot(ScriptSection::Methods);
                $isLaterForm = $other->section === $statement->section && $other->isForm() && ! $statement->isForm();
                $isLater = $isLaterSection || $isLaterForm;

                foreach ($isLater ? $other->declared() : [] as $name) {
                    $isHanded = $statement->section->is(ScriptSection::Composables)
                        && $other->line < $statement->line
                        && $statement->mentions($name);

                    if ($isHanded || $statement->uses($name)) {
                        $conflicts[] = "{$statement->line}: ".implode(', ', $statement->declared())." uses {$name}";
                    }
                }
            }
        }

        return $conflicts;
    }

    /**
     * The code without the comments in it, and without the lines only a comment stood on; one with an instruction for a program stays.
     */
    private static function withoutComments(string $code): string
    {
        $withoutLines = (string) preg_replace('~^[ \t]*(?://(?!\s*@)[^\n]*|/\*(?!\s*@).*?\*/)[ \t]*\n~ms', '', $code);

        return (string) preg_replace_callback(
            self::TOKEN,
            static fn (array $token): string => preg_match('~^(?://|/\*)(?!\s*@)~', $token[0]) === 1 ? '' : $token[0],
            $withoutLines,
        );
    }

    /**
     * @param  ScriptStatement  $statement
     * @return bool
     */
    private static function isImport(ScriptStatement $statement): bool
    {
        return str_starts_with($statement->code, 'import ');
    }

    /**
     * Whether the comment of the statement is that of the component: above its first statement or above its props.
     */
    private static function isDocumented(ScriptStatement $statement): bool
    {
        return str_starts_with($statement->comment, '/**')
            && (self::isImport($statement) || $statement->section->isNotOneOf(ScriptSection::Methods, ScriptSection::Computed));
    }

    /**
     * The statements under each other: short ones of one kind together, every other with a blank line around it.
     *
     * @param  list<ScriptStatement>  $statements
     * @return string
     */
    private static function written(array $statements): string
    {
        $written = '';

        foreach ($statements as $position => $statement) {
            $before = $statements[$position - 1] ?? null;
            $isApart = $before === null || str_contains($statement->written().$before->written(), "\n");

            $written .= ($before === null ? '' : ($isApart ? "\n\n" : "\n")).$statement->written();
        }

        return $written;
    }

    /**
     * Each statement with the comment above it; a comment with nothing under it is the last, without code.
     *
     * @param  string  $body
     * @param  int  $line
     * @return list<ScriptStatement>
     */
    private static function statementsIn(string $body, int $line): array
    {
        $statements = [];
        $comment = '';
        $code = '';
        $depth = 0;

        preg_match_all(self::TOKEN, $body, $tokens);

        foreach ($tokens[0] as $position => $token) {
            $isComment = str_starts_with($token, '//') || str_starts_with($token, '/*');

            if ($code === '' && ($isComment || trim($token) === '')) {
                $comment .= $isComment ? "{$token}\n" : '';
                $line += substr_count($token, "\n");

                continue;
            }

            $code .= $token;

            $depth += match ($token) {
                '(', '[', '{' => 1,
                ')', ']', '}' => -1,
                default => 0,
            };

            if ($depth === 0 && self::isWhole($code, $token, $tokens[0], $position)) {
                $statements[] = new ScriptStatement((string) preg_replace(self::DIVIDER, '', $comment), self::withoutComments($code), $line);

                $line += substr_count($code, "\n");
                $comment = '';
                $code = '';
            }
        }

        if (trim($code) !== '') {
            throw new LogicException("No end was found to the statement at line {$line} of a script.");
        }

        if (trim($comment) !== '') {
            $statements[] = new ScriptStatement($comment, '', $line);
        }

        return $statements;
    }

    /**
     * Whether the code is a whole statement: it ends with a semicolon, or with the block of a function, a choice or a
     * loop. A type goes on where its next line joins another one to it.
     *
     * @param  string  $code
     * @param  string  $token
     * @param  list<string>  $tokens
     * @param  int  $position  where the token stands among them
     * @return bool
     */
    private static function isWhole(string $code, string $token, array $tokens, int $position): bool
    {
        $isBlock = preg_match('/^(?:(?:export )?(?:interface|type)|(?:async )?function|if|for|while)\b/', $code) === 1;
        $isClosedBlock = $token === '}' && ($tokens[$position + 1] ?? '') === "\n" && $isBlock;

        return $token === ';' || ($isClosedBlock && ! self::joinsOn($tokens, $position + 1));
    }

    /**
     * Whether the next word after the line breaks joins another type to the one before it.
     *
     * @param  list<string>  $tokens
     * @param  int  $position
     * @return bool
     */
    private static function joinsOn(array $tokens, int $position): bool
    {
        while (trim($tokens[$position] ?? 'end') === '') {
            $position++;
        }

        return in_array($tokens[$position] ?? '', ['|', '&'], true);
    }
}
