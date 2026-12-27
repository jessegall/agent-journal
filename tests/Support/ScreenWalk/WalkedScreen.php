<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

use RuntimeException;

/**
 * One screen of the installer as its JSON file describes it: the fixed texts it shows, which separate it from others on a
 * terminal, the moves a user has on it, and the fields a user types in.
 */
final readonly class WalkedScreen
{
    /**
     * The action types that only move the cursor or edit a field, so they are no branch of the installer.
     */
    private const array NAVIGATION = [
        'previous',
        'next',
        'previous_tab',
        'next_tab',
        'move',
        'toggle_option',
        'delete_character',
        'clear_field',
        'move_cursor_left',
        'move_cursor_right',
    ];

    /**
     * The fewest characters of a text a cut line still shows for the screen to be known by it.
     */
    private const int SHORTEST_CUT = 8;

    /**
     * The action types a user takes to go on, best first, when a screen offers several.
     */
    private const array FORWARD = [ScreenMove::WAIT, 'go_on', 'start', 'try_again', 'run_step', 'set_value', 'choose'];

    /**
     * @param  string  $key
     * @param  list<string>  $texts
     * @param  list<ScreenMove>  $moves
     * @param  list<string>  $fields
     * @param  bool  $waitsForWork
     * @param  bool  $isDone
     */
    public function __construct(
        public string $key,
        public array $texts,
        public array $moves,
        public array $fields,
        public bool $waitsForWork,
        public bool $isDone,
    ) {}

    /**
     * The screen the JSON describes, under the key.
     *
     * @param  string  $key
     * @param  array<string, mixed>  $screen
     * @return self
     */
    public static function fromJson(string $key, array $screen): self
    {
        $sections = $screen['sections'];
        $itemMoves = [...self::itemMovesOf($sections), ...self::tabMovesOf($sections)];
        $waitsForWork = self::hasSection($sections, 'progress');
        $waitMoves = $waitsForWork ? [ScreenMove::waiting()] : [];

        return new self(
            $key,
            self::textsOf($sections),
            [...$waitMoves, ...$itemMoves, ...self::keyMovesOf($screen, $itemMoves)],
            self::fieldsOf($sections),
            $waitsForWork,
            self::saysDone($sections),
        );
    }

    /**
     * The move of the key, such as item:install or key:escape.
     */
    public function move(string $key): ScreenMove
    {
        foreach ($this->moves as $move) {
            if ($move->key === $key) {
                return $move;
            }
        }

        throw new RuntimeException("The screen {$this->key} has no move {$key}.");
    }

    /**
     * The move a user takes to go on; on a screen that goes on by itself once its work is done, to wait for that.
     */
    public function defaultMove(): ScreenMove
    {
        foreach (self::FORWARD as $action) {
            foreach ($this->moves as $move) {
                if ($move->action === $action) {
                    return $move;
                }
            }
        }

        return $this->moves[0];
    }

    /**
     * The move a user takes to get away from a screen that keeps coming back: quit, else back or close.
     */
    public function exitMove(): ScreenMove
    {
        foreach ($this->moves as $move) {
            if ($move->isQuit()) {
                return $move;
            }
        }

        foreach ($this->moves as $move) {
            if ($move->isLeaving()) {
                return $move;
            }
        }

        return $this->moves[0];
    }

    /**
     * How many of the screen's fixed texts the shown text holds, or null when it misses one of them.
     */
    public function matchCount(string $shown): int|null
    {
        foreach ($this->texts as $text) {
            if (! str_contains($shown, $text) && ! self::showsCut($shown, $text)) {
                return null;
            }
        }

        return count($this->texts);
    }

    /**
     * Whether the shown text holds the start of the text cut off with an ellipsis, as a slim column shows a long line.
     */
    private static function showsCut(string $shown, string $text): bool
    {
        for ($length = mb_strlen($text) - 1; $length >= self::SHORTEST_CUT; $length--) {
            if (str_contains($shown, rtrim(mb_substr($text, 0, $length)).'…')) {
                return true;
            }
        }

        return false;
    }

    /**
     * The text without the lines of boxes and with every run of white space made one space, so a sentence a box wraps
     * over two rows reads as one, as it is compared.
     */
    public static function plain(string $text): string
    {
        $unboxed = (string) preg_replace('/[\x{2500}-\x{259F}]/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $unboxed));
    }

    /**
     * The fixed texts of the screen's sections: titles, lines, rows, notices, labels, questions and keys.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<string>
     */
    private static function textsOf(array $sections): array
    {
        $texts = [];

        foreach ($sections as $section) {
            array_push($texts, ...self::sectionTextsOf($section));
        }

        $fixed = array_filter($texts, self::isFixedText(...));

        return array_values(array_unique(array_map(self::plain(...), $fixed)));
    }

    /**
     * The texts one section shows, fixed or filled in.
     *
     * @param  array<string, mixed>  $section
     * @return list<mixed>
     */
    private static function sectionTextsOf(array $section): array
    {
        return match ($section['type']) {
            'header' => [$section['title'] ?? null, $section['line'] ?? null],
            'text' => $section['lines'] ?? [],
            'list' => self::itemTextsOf($section['items'] ?? []),
            'confirm' => [
                $section['question'] ?? null,
                $section['consequence'] ?? null,
                ...self::itemTextsOf($section['items'] ?? []),
            ],
            'notice' => [$section['notice']['title'] ?? null, $section['notice']['text'] ?? null],
            'field' => [$section['field']['label'] ?? null],
            'button' => [$section['label'] ?? null],
            'tabs' => array_column($section['tabItems'] ?? [], 'label'),
            'progress' => [$section['label'] ?? null],
            'steps' => array_column($section['steps'] ?? [], 'label'),
            'keys' => self::keyTextsOf($section['keys'] ?? []),
            default => [],
        };
    }

    /**
     * The label and line of each row that always shows.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<mixed>
     */
    private static function itemTextsOf(array $items): array
    {
        $texts = [];

        foreach ($items as $item) {
            if (($item['showsWith'] ?? null) !== null) {
                continue;
            }

            $texts[] = $item['label'] ?? null;
            $texts[] = $item['line'] ?? null;
        }

        return $texts;
    }

    /**
     * Each key of the key line as it shows: the key, then what it does, such as Esc quit.
     *
     * @param  list<array<string, mixed>>  $keys
     * @return list<string>
     */
    private static function keyTextsOf(array $keys): array
    {
        $texts = [];

        foreach ($keys as $key) {
            $texts[] = "{$key['key']} {$key['label']}";
        }

        return $texts;
    }

    /**
     * Whether the value is a text the screen always shows the same, not one filled in from its values.
     */
    private static function isFixedText(mixed $text): bool
    {
        return is_string($text) && trim($text) !== '' && preg_match('/\{(state|row)\./', $text) === 0;
    }

    /**
     * A move for each row a user can choose, in the order the cursor reaches them.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<ScreenMove>
     */
    private static function itemMovesOf(array $sections): array
    {
        $moves = [];
        $position = 0;

        foreach ($sections as $section) {
            foreach (self::choosableItemsOf($section) as $item) {
                $presses = [...array_fill(0, $position++, 'down'), 'enter'];
                $action = $item['onSelect']['type'] ?? 'choose';

                $label = $item['label'] ?? $item['key'];
                $mayBeHidden = isset($item['showsWith']);

                $moves[] = new ScreenMove("item:{$item['key']}", $label, $presses, $action, $mayBeHidden);
            }
        }

        return $moves;
    }

    /**
     * The rows of the section the cursor can stand on: the items of a list or a question, or the one of a button.
     *
     * @param  array<string, mixed>  $section
     * @return list<array<string, mixed>>
     */
    private static function choosableItemsOf(array $section): array
    {
        $isChoosable = $section['type'] === 'confirm' || ($section['type'] === 'list' && ($section['isChoosable'] ?? false));

        return match (true) {
            $isChoosable => $section['items'],
            $section['type'] === 'button' => [$section],
            default => [],
        };
    }

    /**
     * A move for each tab that is not open: from the row of tabs, above the first row, as many tabs to the right.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<ScreenMove>
     */
    private static function tabMovesOf(array $sections): array
    {
        $moves = [];

        foreach ($sections as $section) {
            $tabs = $section['type'] === 'tabs' ? $section['tabItems'] : [];
            $keys = array_column($tabs, 'key');
            $open = (int) array_search($section['openKey'] ?? null, $keys, true);

            foreach ($tabs as $position => $tab) {
                if ($position !== $open) {
                    $steps = ($position - $open + count($tabs)) % count($tabs);

                    $moves[] = new ScreenMove("tab:{$tab['key']}", $tab['label'], ['up', ...array_fill(0, $steps, 'right')], 'next_tab');
                }
            }
        }

        return $moves;
    }

    /**
     * A move for each key that does something of its own: the keys of the key line first, then the other keys the
     * screen binds, each doing what its first binding says, as the menu library reads it. Enter chooses the row the
     * cursor is on, so it is a row's move, and does nothing on a screen without rows unless the key line shows it.
     *
     * @param  array<string, mixed>  $screen
     * @param  list<ScreenMove>  $itemMoves
     * @return list<ScreenMove>
     */
    private static function keyMovesOf(array $screen, array $itemMoves): array
    {
        $bindings = $screen['bindings'] ?? [];
        $moves = [];
        $actions = array_map(self::actionOfMove(...), $itemMoves);

        foreach (self::inputsInOrder($screen) as $input => $isShown) {
            $binding = self::bindingOf($bindings, $input);
            $action = $binding['onSelect']['type'] ?? null;
            $identity = json_encode($binding['onSelect'] ?? null);
            $isDuplicate = ! $isShown && in_array($identity, $actions, true);
            $isChoosingItem = $action === 'choose' && ($itemMoves !== [] || ! $isShown);

            if (! is_string($action) || in_array($action, self::NAVIGATION, true) || $isChoosingItem || $isDuplicate) {
                continue;
            }

            $actions[] = $identity;

            $moves[] = new ScreenMove('key:'.$input, self::keyLabelOf($binding), [self::pressOf($input)], $action);
        }

        return $moves;
    }

    /**
     * The key with what it does, such as Esc (quit), or the key alone when what it does is filled in from values.
     *
     * @param  array<string, mixed>  $binding
     * @return string
     */
    private static function keyLabelOf(array $binding): string
    {
        if (str_contains($binding['label'], '{state.')) {
            return $binding['key'];
        }

        return "{$binding['key']} ({$binding['label']})";
    }

    /**
     * Each input the screen reads, the ones its key line shows first, with whether the key line shows it.
     *
     * @param  array<string, mixed>  $screen
     * @return array<string, bool>
     */
    private static function inputsInOrder(array $screen): array
    {
        $inputs = [];

        foreach ($screen['sections'] as $section) {
            $keys = $section['type'] === 'keys' ? $section['keys'] ?? [] : [];

            foreach ($keys as $key) {
                $inputs[$key['input'][0]] = true;
            }
        }

        foreach ($screen['bindings'] as $binding) {
            $inputs[$binding['input'][0]] ??= false;
        }

        return $inputs;
    }

    /**
     * The first binding that reads the input, which is what the key does.
     *
     * @param  list<array<string, mixed>>  $bindings
     * @param  string  $input
     * @return array<string, mixed>
     */
    private static function bindingOf(array $bindings, string $input): array
    {
        foreach ($bindings as $binding) {
            if (in_array($input, $binding['input'], true)) {
                return $binding;
            }
        }

        return [];
    }

    /**
     * What the move's action is, as a binding names it, so a key that does the same as a row is known.
     */
    private static function actionOfMove(ScreenMove $move): string
    {
        return (string) json_encode([
            'type' => $move->action,
            'values' => [],
        ]);
    }

    /**
     * The key a terminal session presses for an input the menu library reads, such as d for text:d.
     */
    private static function pressOf(string $input): string
    {
        if (str_starts_with($input, 'text:')) {
            return substr($input, 5);
        }

        return $input;
    }

    /**
     * The names of the screen's text fields, top to bottom.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<string>
     */
    private static function fieldsOf(array $sections): array
    {
        $fields = [];

        foreach ($sections as $section) {
            if ($section['type'] === 'field') {
                $fields[] = $section['field']['name'];
            }
        }

        return $fields;
    }

    /**
     * Whether the screen's header says the work is done, as the last screen of an install does.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return bool
     */
    private static function saysDone(array $sections): bool
    {
        foreach ($sections as $section) {
            if ($section['type'] === 'header' && ($section['isDone'] ?? false) === true) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the screen has a section of the type.
     *
     * @param  list<array<string, mixed>>  $sections
     * @param  string  $type
     * @return bool
     */
    private static function hasSection(array $sections, string $type): bool
    {
        foreach ($sections as $section) {
            if ($section['type'] === $type) {
                return true;
            }
        }

        return false;
    }
}
