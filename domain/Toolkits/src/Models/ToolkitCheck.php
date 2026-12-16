<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
use Domain\Toolkits\Data\ProgramCheckData;
use Domain\Toolkits\Enums\CheckStatus;
use Domain\Toolkits\Resources\ToolkitCheckResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * The check of one program in one attempt of a build, kept as it ended: whether the build needs it, the path it was
 * expected at and found at, how it exited and the end of its output.
 *
 * @property string $id
 * @property string $toolkit_build_id
 * @property int $attempt_number
 * @property string $check_key
 * @property bool $essential
 * @property string $tool
 * @property string $alias
 * @property string $expected_path
 * @property Option<string> $resolved_path
 * @property CheckStatus $status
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
#[Table('toolkit_checks')]
final class ToolkitCheck extends ChildModel
{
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
     * @column resolved_path \PhpOption\Option<string>
     * @column status \Domain\Toolkits\Enums\CheckStatus
     * @column exit_code \PhpOption\Option<int>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'essential' => 'boolean',
            'resolved_path' => OptionCast::class,
            'status' => CheckStatus::class,
            'exit_code' => OptionCast::class,
            'elapsed_ms' => 'integer',
            'dropped_bytes' => 'integer',
            'dropped_lines' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its build, as the check of one program in one of its attempts, kept as it ended.
     */
    public static function create(ToolkitBuild $build, int $attemptNumber, ProgramCheckData $check): self
    {
        $record = new self();

        $record->toolkit_build_id = $build->id;
        $record->attempt_number = $attemptNumber;
        $record->check_key = $check->key;
        $record->essential = $check->essential;
        $record->tool = $check->tool;
        $record->alias = $check->alias;
        $record->expected_path = $check->expectedPath;
        $record->resolved_path = $check->resolvedPath;
        $record->status = $check->status;
        $record->exit_code = $check->exitCode;
        $record->elapsed_ms = $check->elapsedMs;
        $record->tail = $check->tail;
        $record->dropped_bytes = $check->droppedBytes;
        $record->dropped_lines = $check->droppedLines;

        $record->save();

        return $record;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the program ran as the check expects.
     */
    public function hasPassed(): bool
    {
        return $this->status->is(CheckStatus::Passed);
    }

    /**
     * Whether the program was checked and did not run as expected.
     */
    public function hasFailed(): bool
    {
        return $this->status->is(CheckStatus::Failed);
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
    public function asResource(): ToolkitCheckResource
    {
        return ToolkitCheckResource::from($this);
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
}
