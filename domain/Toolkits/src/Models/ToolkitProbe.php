<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Models\Concerns\Api\ToolkitProbeRelationApi;
use Domain\Toolkits\Resources\ToolkitProbeResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The check of one program in one attempt of a build, kept as it ended: whether the build needs it, the path it was
 * expected at and found at, how it exited and the end of its output.
 *
 * @property string $id
 * @property string $toolkit_build_id
 * @property int $attempt_number
 * @property string $probe_key
 * @property bool $essential
 * @property string $tool
 * @property string $alias
 * @property string $expected_path
 * @property Option<string> $resolved_path
 * @property ProbeStatus $status
 * @property Option<int> $exit_code
 * @property int $elapsed_ms
 * @property string $tail
 * @property int $dropped_bytes
 * @property int $dropped_lines
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ToolkitBuild $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_probes')]
final class ToolkitProbe extends ChildModel
{
    use ToolkitProbeRelationApi;

    /**
     * @var array<string, int|string>
     */
    protected $attributes = [
        'elapsed_ms' => 0,
        'tail' => '',
        'dropped_bytes' => 0,
        'dropped_lines' => 0,
    ];

    /**
     * @column resolved_path \App\Engine\Options\Option<string>
     * @column status \Domain\Toolkits\Enums\ProbeStatus
     * @column exit_code \App\Engine\Options\Option<int>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'essential' => 'boolean',
            'resolved_path' => ClearableOption::class,
            'status' => ProbeStatus::class,
            'exit_code' => ClearableOption::class,
            'elapsed_ms' => 'integer',
            'dropped_bytes' => 'integer',
            'dropped_lines' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its build, as the check of one program in one of its attempts, kept as it ended.
     */
    public static function create(ToolkitBuild $build, ToolkitAttempt $attempt, ProgramProbeData $probe): self
    {
        $record = new self();

        $record->setToolkitBuild($build);

        $record->attempt_number = $attempt->number;
        $record->probe_key = $probe->key;
        $record->essential = $probe->isEssential;
        $record->tool = $probe->tool;
        $record->alias = $probe->alias;
        $record->expected_path = $probe->expectedPath;
        $record->resolved_path = $probe->resolvedPath;
        $record->status = $probe->status;
        $record->exit_code = $probe->exitCode;
        $record->elapsed_ms = $probe->elapsedMs;
        $record->tail = $probe->tail;
        $record->dropped_bytes = $probe->droppedBytes;
        $record->dropped_lines = $probe->droppedLines;

        $record->save();

        return $record;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ToolkitBuild, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(ToolkitBuild::class, 'toolkit_build_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the program ran as the check expects.
     */
    public function hasPassed(): bool
    {
        return $this->status->is(ProbeStatus::Passed);
    }

    /**
     * Whether the program was checked and did not run as expected.
     */
    public function hasFailed(): bool
    {
        return $this->status->is(ProbeStatus::Failed);
    }

    // ----------[ Getters ]----------

    /**
     * The command with the end of its output and how it exited.
     */
    public function problemText(): string
    {
        $exit = $this->exit_code->map(static fn (int $code): string => "exit {$code}")->getOrElse('');

        return trim(implode("\n", array_filter([$this->alias, $this->tail, $exit])));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitProbeResource
    {
        return ToolkitProbeResource::from($this);
    }
}
