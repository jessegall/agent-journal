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
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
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
 * @property bool $is_essential
 * @property string $tool
 * @property string $alias
 * @property string $expected_path
 * @property-read ClearableOption<string> $resolved_path
 * @property-write string|Option<string> $resolved_path
 * @property ProbeStatus $status
 * @property-read ClearableOption<int> $exit_code
 * @property-write int|Option<int> $exit_code
 * @property int $elapsed_ms
 * @property-read ClearableOption<string> $tail
 * @property-write string|Option<string> $tail
 * @property int $dropped_bytes
 * @property int $dropped_lines
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ToolkitBuild $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withAttemptNumber(int $attemptNumber)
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
        'dropped_bytes' => 0,
        'dropped_lines' => 0,
    ];

    /**
     * @column resolved_path \App\Engine\Options\ClearableOption<string>
     * @column status \Domain\Toolkits\Enums\ProbeStatus
     * @column exit_code \App\Engine\Options\ClearableOption<int>
     * @column tail \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'is_essential' => 'boolean',
            'resolved_path' => ClearableOption::class,
            'status' => ProbeStatus::class,
            'exit_code' => ClearableOption::class,
            'elapsed_ms' => 'integer',
            'tail' => ClearableOption::class,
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
        $record->is_essential = $probe->isEssential;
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
        $pieces = [
            $this->alias,
        ];

        foreach ($this->tail as $tail) {
            $pieces[] = $tail;
        }

        foreach ($this->exit_code as $code) {
            $pieces[] = "exit {$code}";
        }

        $shownPieces = array_filter($pieces);

        return trim(implode("\n", $shownPieces));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitProbeResource
    {
        return ToolkitProbeResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the records to those with the attempt number.
     *
     * @param  Builder<self>  $query
     * @param  int  $attemptNumber
     */
    #[Scope]
    protected function withAttemptNumber(Builder $query, int $attemptNumber): void
    {
        $query->where('attempt_number', $attemptNumber);
    }
}
