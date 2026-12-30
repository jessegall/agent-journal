<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use App\Engine\Bus\CommandBuilder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Finds a record of the full database for a value that names one: the central one of its type, else the newest, and at
 * a later turn one in another state.
 */
final readonly class RecordFinder
{
    /**
     * How many turns there are: more than any record has states.
     */
    public const int TURNS = 10;

    /**
     * How many of the turns go by the state of a record; the last ones take records of the agent that calls.
     */
    private const int TURNS_BY_STATE = 7;

    /**
     * The turn at which no records that belong together are taken.
     */
    private const int TURN_APART = 1;

    /**
     * The type of record a value stands for that has another name than its type.
     */
    private const array TYPES = ['into' => 'tag'];

    /**
     * The names under which a value stands for an actor.
     */
    private const array ACTORS = ['actor', 'holder', 'member', 'owner', 'reader', 'receiver', 'with'];

    /**
     * The names that stand for words in a form, though an address names a record so too.
     */
    private const array WORDS = ['start', 'text', 'value'];

    /**
     * What stands before the name of a command, a tool or an endpoint where a valid input for it is noted.
     */
    public const string NOTED = 'input:';

    /**
     * The endings of a field that says which state of a record was seen, each also the name of a column.
     */
    private const array SEEN = ['version', 'revision', 'digest'];

    /**
     * @param  Connection  $connection
     * @param  RecordTypeRegistry  $types
     * @param  array<string, string>  $recordIds  the id of each record made for an address, by that address
     * @param  int  $turn  which record of a type is taken: 0 for the central one, and each next in another state
     */
    public function __construct(
        private Connection $connection,
        private RecordTypeRegistry $types,
        private array $recordIds,
        private int $turn = 0,
    ) {}

    /**
     * Whether this is the finder of the first turn.
     */
    public function isAtFirstTurn(): bool
    {
        return $this->turn === 0;
    }

    /**
     * The valid values noted for the command, the tool or the endpoint when its records were made; none for most.
     *
     * @param  string  $name
     * @return array<string, mixed>
     */
    public function notedFor(string $name): array
    {
        $noted = $this->turn === 0 ? $this->recordIds[self::NOTED.$name] ?? '{}' : '{}';

        return json_decode($noted, true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Records that belong together, by the name each stands under: the first that is one, with those that are parts of
     * it or were joined with it. The first is another one when nothing belongs to it. A name that has nothing to do
     * with the first is left out. At one turn there are none, so each record is taken by itself too.
     *
     * @param  non-empty-list<string>  $names
     * @param  array<string, class-string<Model>>  $classes  the class of a record, by its name; else it is its type
     * @return array<string, string>
     */
    public function together(array $names, array $classes = []): array
    {
        $isRecord = fn (string $name): bool => $this->tablesFor($name, '', $classes) !== [];
        $first = array_find($names, $isRecord) ?? $names[0];
        $table = $this->tablesFor($first, '', $classes)[0] ?? null;
        $id = isset($classes[$first]) ? $this->idOfClass($classes[$first]) : $this->idFor($first);

        if ($this->turn === self::TURN_APART || $table === null || $id->isEmpty()) {
            return [];
        }

        $found = [$first => $id->get()];

        foreach (array_diff($names, [$first], self::ACTORS, self::WORDS) as $name) {
            foreach ($this->tablesFor($name, $table, $classes) as $other) {
                foreach ($this->joined($table, $found[$first], $other, count($found) === 1) as [$firstId, $otherId]) {
                    $found = [
                        ...$found,
                        $first => $firstId,
                        $name => $otherId,
                    ];

                    continue 3;
                }
            }
        }

        return $found;
    }

    /**
     * What the records hold in the columns that say in which state they are, for the fields that ask for what was
     * seen, such as seenRevision; the last record that has the column counts.
     *
     * @param  list<string>  $fields
     * @param  array<string, string>  $ids  the records, by their names
     * @param  array<string, class-string<Model>>  $classes
     * @return array<string, int|string>
     */
    public function seenValues(array $fields, array $ids, array $classes): array
    {
        $seen = [];

        foreach (array_intersect_key($classes, $ids) as $name => $class) {
            $row = (array) $this->connection->table(new $class()->getTable())->where('id', $ids[$name])->first();

            foreach ($fields as $field) {
                $column = Str::afterLast(Str::snake($field), '_');

                if (in_array($column, self::SEEN, true) && isset($row[$column])) {
                    $seen[$field] = $row[$column];
                }
            }
        }

        return $seen;
    }

    /**
     * The tables the records with the name can stand in: that of its class or its type, and that of the parts of the
     * first one with the name, such as automation_runs for run.
     *
     * @param  string  $name
     * @param  string  $firstTable
     * @param  array<string, class-string<Model>>  $classes
     * @return list<string>
     */
    private function tablesFor(string $name, string $firstTable, array $classes): array
    {
        if (isset($classes[$name])) {
            return [new $classes[$name]()->getTable()];
        }

        $type = $this->types->findClassOf(Str::snake(self::TYPES[$name] ?? $name));
        $tables = [...$type->map(static fn (string $class): string => new $class()->getTable())];
        $parts = Str::singular($firstTable).'_'.Str::plural(Str::snake($name));

        if ($firstTable !== '' && $this->connection->getSchemaBuilder()->hasColumn($parts, 'id')) {
            $tables[] = $parts;
        }

        return $tables;
    }

    /**
     * The first record and one of the other table that belong together: a part of the first, or one a third table joins
     * with it; at each turn another one. None when the tables have nothing to do with each other.
     *
     * @param  string  $table
     * @param  string  $id
     * @param  string  $other
     * @param  bool  $mayMove  whether another first record will do when nothing belongs to this one
     * @return Option<array{string, string}>
     */
    private function joined(string $table, string $id, string $other, bool $mayMove): Option
    {
        foreach ($this->joinsOf($table, $other) as [$source, $firstColumn, $otherColumn]) {
            $rows = $this->connection->table($source)
                ->whereNotNull($firstColumn)
                ->whereNotNull($otherColumn)
                ->orderByDesc($otherColumn);

            $row = $rows->clone()->where($firstColumn, $id)->offset($this->turn)->first()
                ?? $rows->clone()->where($firstColumn, $id)->first()
                ?? ($mayMove ? $rows->clone()->offset($this->turn)->first() : null);

            if ($row !== null) {
                return new Some([(string) $row->{$firstColumn}, (string) $row->{$otherColumn}]);
            }
        }

        return new None();
    }

    /**
     * Where the two tables are joined, each a table with the column of the first record and that of the other.
     *
     * @param  string  $table
     * @param  string  $other
     * @return list<array{string, string, string}>
     */
    private function joinsOf(string $table, string $other): array
    {
        $schema = $this->connection->getSchemaBuilder();
        $firstColumn = Str::singular($table).'_id';
        $joins = [];

        foreach ($schema->getForeignKeys($other) as $key) {
            if ($key['foreign_table'] === $table) {
                $joins[] = [$other, $key['columns'][0], 'id'];
            }
        }

        if ($joins === [] && $schema->hasColumns($other, ['id', $firstColumn])) {
            $joins[] = [$other, $firstColumn, 'id'];
        }

        $otherColumn = Str::singular($other).'_id';

        $between = $this->connection->table('information_schema.columns')
            ->where('table_schema', 'public')
            ->whereIn('column_name', [$firstColumn, $otherColumn])
            ->groupBy('table_name')
            ->havingRaw('count(*) = 2')
            ->orderBy('table_name')
            ->pluck('table_name');

        foreach ($firstColumn === $otherColumn ? [] : $between as $source) {
            $joins[] = [(string) $source, $firstColumn, $otherColumn];
        }

        return $joins;
    }

    /**
     * The value for the open part an address ends with, such as tasks/{task}. The whole address goes first, as it can
     * need another record in a part than the addresses above it.
     *
     * @param  string  $address
     * @param  string  $whole
     * @return Option<string>
     */
    public function valueAt(string $address, string $whole): Option
    {
        $own = $whole.'#'.strrchr($address, '{');

        $part = strrchr($address, '{');
        $type = trim($part, '{?}');

        $ofPart = array_filter(
            $this->recordIds,
            static fn (string $made): bool => strrchr($made, '{') === $part,
            ARRAY_FILTER_USE_KEY,
        );

        $id = $this->recordIds[$own] ?? $this->recordIds[$address] ?? array_first($ofPart);

        if ($id === null) {
            return $this->idOfType($type);
        }

        return new Some($this->turned($type, $id));
    }

    /**
     * A record of the type with the name, such as task; none for a name that is no type.
     *
     * @param  string  $type
     * @return Option<string>
     */
    public function idOfType(string $type): Option
    {
        foreach ($this->types->findClassOf(Str::snake($type)) as $class) {
            return $this->oneOf(new $class()->getTable());
        }

        return new None();
    }

    /**
     * A record of the class that belongs to the one with the id, else any of the class.
     *
     * @param  class-string<Model>  $class
     * @param  string  $parentId
     * @return Option<string>
     */
    public function childOf(string $class, string $parentId): Option
    {
        $table = new $class()->getTable();

        foreach ($this->connection->getSchemaBuilder()->getForeignKeys($table) as $key) {
            $child = $this->connection->table($table)->where($key['columns'][0], $parentId)->value('id');

            if ($child !== null) {
                return new Some((string) $child);
            }
        }

        return $this->idOfClass($class);
    }

    /**
     * A record of the class: the one made for an address of its type, else one that belongs to such a record, else the
     * newest.
     *
     * @param  class-string<Model>  $class
     * @return Option<string>
     */
    public function idOfClass(string $class): Option
    {
        $type = Str::snake(class_basename($class));

        foreach ($this->recordIds as $address => $id) {
            if (str_ends_with($address, '{'.$type.'}')) {
                return $this->inTurn(new $class()->getTable(), $id);
            }
        }

        $table = new $class()->getTable();

        return $this->idIn($table);
    }

    /**
     * A record of the table that belongs to a central one, else the newest.
     *
     * @param  string  $table
     * @return Option<string>
     */
    private function idIn(string $table): Option
    {
        foreach ($this->connection->getSchemaBuilder()->getForeignKeys($table) as $key) {
            $ofCentral = $this->connection->table($table)->whereIn(
                $key['columns'][0],
                array_values($this->recordIds),
            )->value('id');

            if ($ofCentral !== null) {
                return $this->inTurn($table, (string) $ofCentral);
            }
        }

        return $this->oneOf($table);
    }

    /**
     * The actor of the agent in the central chat.
     *
     * @return Option<string>
     */
    public function agentActorId(): Option
    {
        $members = $this->connection->table('inbox_members')->where('inbox_id', $this->recordIds['chats/{inbox}']);

        return Option::fromValue(
            $members->whereIn('actor_id', $this->connection->table('agents')->select('actor_id'))->value('actor_id'),
        );
    }

    /**
     * The id of a record for a field, by its name: task, taskId, tasks and taskIds all name a task.
     *
     * @param  string  $field
     * @return Option<string>
     */
    public function idFor(string $field): Option
    {
        $name = Str::singular(CommandBuilder::argumentOf($field));
        $type = self::TYPES[$name] ?? $name;

        if (in_array($type, self::WORDS, true)) {
            return new None();
        }

        if (in_array($type, self::ACTORS, true)) {
            return $this->agentActorId();
        }

        foreach ($this->recordIds as $address => $id) {
            if (str_ends_with($address, '{'.$type.'}')) {
                return new Some($this->turned($type, $id));
            }
        }

        return $this->idOfType($type)->orElse($this->idOfPart($type));
    }

    /**
     * A record of the part of another with the name, such as a chapter of a book in the table book_chapters.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private function idOfPart(string $name): Option
    {
        $ending = '_'.Str::plural(Str::snake($name));
        $tables = array_column($this->connection->getSchemaBuilder()->getTables('public'), 'name');

        foreach (array_filter($tables, static fn (string $table): bool => str_ends_with($table, $ending)) as $table) {
            if ($this->connection->getSchemaBuilder()->hasColumns($table, ['id', 'created_at'])) {
                return $this->idIn($table);
            }
        }

        return new None();
    }

    /**
     * Records as text, such as task:01J..., for a field that names a record of any type: one of each type with a page.
     *
     * @param  string  $field
     * @return list<string>
     */
    public function referencesFor(string $field): array
    {
        if (! in_array($field, ['record', 'records', 'source', 'target', 'destination', 'audience'], true)) {
            return [];
        }

        $references = [];

        foreach (['task', 'document', 'question', 'note', 'plan', 'project', 'inbox', 'tag'] as $type) {
            foreach ($this->idFor($type) as $id) {
                $references[] = "{$type}:{$id}";
            }
        }

        return $this->startingAtTurn($references);
    }

    /**
     * The values in the same order, starting with that of the turn.
     *
     * @template TValue
     *
     * @param  list<TValue>  $values
     * @return list<TValue>
     */
    public function startingAtTurn(array $values): array
    {
        $start = $values === [] ? 0 : $this->turn % count($values);

        return [...array_slice($values, $start), ...array_slice($values, 0, $start)];
    }

    /**
     * The record of the type itself, or at a later turn one in another state; what is no record of a type stays as it
     * is.
     */
    private function turned(string $type, string $id): string
    {
        return $this->types->findClassOf(Str::snake($type))
            ->flatMap(fn (string $class): Option => $this->inTurn(new $class()->getTable(), $id))
            ->getOrElse($id);
    }

    /**
     * What records hold in a column with the name of the field, such as a model an account offers; at a later turn
     * another one goes first, and at the first turn there are none, so a made up value is tried before those.
     *
     * @param  string  $field
     * @return list<string>
     */
    public function storedValuesFor(string $field): array
    {
        $column = Str::snake($field);

        $tables = $this->turn === 0 ? [] : $this->connection->table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('column_name', $column)
            ->whereIn('data_type', ['text', 'character varying'])
            ->orderBy('table_name')
            ->pluck('table_name');

        $values = [];

        foreach ($tables as $table) {
            array_push(
                $values,
                ...$this->connection->table($table)->whereNotNull($column)->distinct()->limit(3)->pluck($column)->all(),
            );
        }

        return $this->startingAtTurn(array_values(array_unique($values)));
    }

    /**
     * The newest record of the table, or at a later turn one in another state.
     *
     * @param  string  $table
     * @return Option<string>
     */
    private function oneOf(string $table): Option
    {
        $order = $this->connection->getSchemaBuilder()->hasColumn($table, 'created_at') ? 'created_at' : 'id';

        return Option::fromValue($this->connection->table($table)->orderByDesc($order)->value('id'))
            ->flatMap(fn (string $newest): Option => $this->inTurn($table, $newest));
    }

    /**
     * The record itself at the first turn; at a later one the next that is in another state, or else just another one.
     *
     * @param  string  $table
     * @param  string  $firstId
     * @return Option<string>
     */
    private function inTurn(string $table, string $firstId): Option
    {
        if ($this->turn === 0) {
            return new Some($firstId);
        }

        if ($this->turn > self::TURNS_BY_STATE) {
            return $this->ofAgent($table)->orElse(new Some($firstId));
        }

        $others = $this->connection->table($table)->where('id', '!=', $firstId);

        if ($this->connection->getSchemaBuilder()->hasColumn($table, 'status')) {
            $others->selectRaw('min(id) as id')->groupBy('status')->orderBy('status');
        } else {
            $others->select('id')->orderByDesc('created_at')->limit(self::TURNS_BY_STATE);
        }

        $ids = $others->pluck('id')->all();

        return new Some((string) ($ids[$this->turn - 1] ?? $firstId));
    }

    /**
     * A record of the agent that calls, at each of the last turns another one, as an agent changes mostly its own; none
     * in a table without owners.
     *
     * @param  string  $table
     * @return Option<string>
     */
    private function ofAgent(string $table): Option
    {
        $hasOwner = $this->connection->getSchemaBuilder()->hasColumn($table, 'actor_id');

        foreach ($this->agentActorId()->filter(static fn (): bool => $hasOwner) as $actorId) {
            $id = $this->connection->table($table)
                ->where('actor_id', $actorId)
                ->orderByDesc('created_at')
                ->offset($this->turn - self::TURNS_BY_STATE - 1)
                ->value('id');

            return Option::fromValue($id);
        }

        return new None();
    }
}
