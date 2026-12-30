<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use Domain\Plugins\Enums\PluginProposalStatus;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Gives the copied records the shapes in which a journal gets slow: agents many levels below each other, projects that
 * are gone while others still name them, and long texts.
 */
#[WritesRecords('the shape of a journal after months of use, in one statement for each')]
final readonly class JournalShapes
{
    /**
     * How many agents stand below the central one.
     */
    public const int AGENTS_BELOW = 900;

    /**
     * How many levels those agents take.
     */
    public const int LEVELS = 5;

    /**
     * How many projects are left once the others are deleted.
     */
    private const int KEPT_PROJECTS = 750;

    /**
     * How many runs are still open, as so many agents work at one moment.
     */
    private const int OPEN_RUNS = 40;

    /**
     * How many records of each type the agent that calls the tools gets.
     */
    private const int RECORDS_OF_CALLER = 3;

    /**
     * The tables of which some records get a long text, with the column for it.
     */
    private const array LONG_TEXTS = [
        'messages' => 'body',
        'task_logs' => 'text',
        'documents' => 'body',
        'comments' => 'text',
    ];

    public function __construct(private Connection $connection) {}

    /**
     * Forms them, with the agent as the one above all others, and the task as the work of one far below it.
     */
    public function form(string $agentId, string $taskId): void
    {
        $deepestId = $this->stackAgentsBelow($agentId);

        $this->giveTask($taskId, $deepestId);
        $this->deleteProjects();
        $this->endRuns();
        $this->lengthenTexts();
        $this->partFiles();

        $this->connection->statement('analyze');
    }

    /**
     * Has nothing the actor proposed wait any more, as only a few plugins of one agent may wait at once.
     */
    public function decideProposalsOf(string $actorId): void
    {
        $this->connection->table('plugin_proposals')
            ->where('actor_id', $actorId)
            ->update(['status' => PluginProposalStatus::Refused->value]);
    }

    /**
     * Lets each artifact stand at the newest version there is of it, as copies of versions run ahead of it, and gives the
     * number of the one with the id.
     */
    public function catchUpArtifacts(string $artifactId): int
    {
        $newest = $this->connection->table('artifact_versions')
            ->selectRaw('max(number)')
            ->whereColumn('artifact_id', 'artifacts.id');

        $this->connection->table('artifacts')
            ->whereIn('id', $this->connection->table('artifact_versions')->select('artifact_id'))
            ->update(['version' => $newest]);

        return (int) $this->connection->table('artifacts')->where('id', $artifactId)->value('version');
    }

    /**
     * Gives the actor some records of each table, as if it had made them: an agent changes only what is its own. A
     * table in which an actor has one record at most is left alone.
     *
     * @param  string  $actorId
     * @param  list<string>  $tables
     * @param  list<string>  $kept  the ids of the records that stay with who made them
     */
    public function giveRecordsTo(string $actorId, array $tables, array $kept): void
    {
        $schema = $this->connection->getSchemaBuilder();

        foreach ($tables as $table) {
            $uniques = array_filter($schema->getIndexes($table), static fn (array $index): bool => $index['unique']);
            $isOnePerActor = in_array('actor_id', array_merge(...array_column($uniques, 'columns')), true);

            if ($isOnePerActor || ! $schema->hasColumns($table, ['id', 'actor_id', 'created_at'])) {
                continue;
            }

            $ids = $this->connection->table($table)
                ->where('actor_id', '<>', $actorId)
                ->whereNotIn('id', $kept)
                ->orderByDesc('id')
                ->limit(self::RECORDS_OF_CALLER)
                ->pluck('id');

            $this->connection->table($table)->whereIn('id', $ids)->update(['actor_id' => $actorId]);
        }
    }

    /**
     * Puts agents below the one, each level about four times as wide as the one above it, and gives one of the lowest.
     */
    private function stackAgentsBelow(string $agentId): string
    {
        $ids = $this->connection->table('agents')
            ->where('id', '<>', $agentId)
            ->orderByDesc('number')
            ->limit(self::AGENTS_BELOW)
            ->pluck('id')
            ->all();

        // Below one agent no two have the same key of their driver.
        $this->connection->table('agents')
            ->whereIn('id', $ids)
            ->whereNotNull('native_key')
            ->update(['native_key' => new Expression('id')]);

        $above = [$agentId];
        $width = 3;

        for ($level = 1; $level <= self::LEVELS; $level++) {
            $isLast = $level === self::LEVELS;
            $own = array_splice($ids, 0, $isLast ? count($ids) : $width);

            foreach (array_chunk($own, (int) ceil(count($own) / count($above))) as $place => $children) {
                $this->connection->table('agents')->whereIn('id', $children)->update(['parent_id' => $above[$place]]);
            }

            $above = $own;
            $width *= 3;
        }

        return $above[0];
    }

    /**
     * Gives the task to the agent, which works on it below the others and is in no chat itself, as no agent between it
     * and the one above all is.
     */
    private function giveTask(string $taskId, string $agentId): void
    {
        $agents = $this->connection->table('agents');
        $holderId = $agents->clone()->where('id', $agentId)->value('actor_id');
        $line = [];

        for ($id = $agentId; $id !== null; $id = $agents->clone()->where('id', $id)->value('parent_id')) {
            $line[] = $agents->clone()->where('id', $id)->value('actor_id');
        }

        // The last of the line is the one above all, which stays in its chats.
        $this->connection->table('inbox_members')->whereIn('actor_id', array_slice($line, 0, -1))->delete();

        $this->connection->table('tasks')->where('id', $taskId)->update([
            'holder_actor_id' => $holderId,
            'status' => 'started',
        ]);
    }

    /**
     * Deletes most of the copied projects as the database does, so what named one in words still does.
     */
    private function deleteProjects(): void
    {
        // The first copies are those of the central project.
        $gone = $this->connection->table('projects')
            ->orderBy('number')
            ->offset(self::KEPT_PROJECTS)
            ->limit(PHP_INT_MAX)
            ->pluck('id');

        foreach ($gone->chunk(500) as $ids) {
            $this->connection->table('tasks')->whereIn('project_id', $ids)->update(
                [
                    'project_id' => null,
                    'place' => 'outside',
                ],
            );

            $this->connection->table('notes')->whereIn('project_id', $ids)->update(['project_id' => null]);
            $this->connection->table('projects')->whereIn('id', $ids)->delete();
        }
    }

    /**
     * Ends the runs but the newest ones.
     */
    private function endRuns(): void
    {
        $open = $this->connection->table('driver_runs')->where('is_ended', false);
        $kept = $open->clone()->orderByDesc('created_at')->limit(self::OPEN_RUNS)->pluck('id');

        $open->whereNotIn('id', $kept)->update(['is_ended' => true]);
    }

    /**
     * Makes some of the texts as long as an agent writes them.
     */
    private function lengthenTexts(): void
    {
        $text = Str::repeat("A line of a long text, as an agent writes it when it hands in its work.\n\n", 120);

        foreach (self::LONG_TEXTS as $table => $column) {
            $this->connection->statement(
                "update {$table} set {$column} = left(?, 4000)
                 where id in (select id from {$table} order by md5(id) limit 60)",
                [$text],
            );
        }
    }

    /**
     * Gives each copy of a file a path of its own, as every file that is sent gets. The first row is the file itself.
     */
    private function partFiles(): void
    {
        $this->connection->statement(
            'update uploads set stored_path = concat(id, \'/\', stored_path)
             where ctid not in (select min(ctid) from uploads group by stored_path)',
        );
    }
}
