<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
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

    // ----------[ Getters ]----------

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
