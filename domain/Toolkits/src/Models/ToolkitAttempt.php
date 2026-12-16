<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Resources\ToolkitAttemptResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * One attempt at a build by one worker: the hash of its lease, the release it ran under, the steps it installed, the
 * image it made and the digest of its whole proof.
 *
 * @property string $id
 * @property string $toolkit_build_id
 * @property int $number
 * @property Option<string> $lease_hash
 * @property Option<string> $lease_until
 * @property string $release
 * @property Option<string> $observed_target
 * @property string $stage
 * @property list<array<string,mixed>> $steps
 * @property list<string> $artifact_refs
 * @property Option<string> $image_digest
 * @property Option<string> $proof_digest
 * @property BuildStatus $status
 * @property string $tail
 * @property int $dropped_bytes
 * @property int $dropped_lines
 * @property string $started_at
 * @property Option<string> $ended_at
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
#[Table('toolkit_attempts')]
final class ToolkitAttempt extends ChildModel
{
    /**
     * @var array<string, int|string>
     */
    protected $attributes = [
        'stage' => '',
        'steps' => '[]',
        'artifact_refs' => '[]',
        'tail' => '',
        'dropped_bytes' => 0,
        'dropped_lines' => 0,
    ];

    /**
     * @column lease_hash \PhpOption\Option<string>
     * @column lease_until \PhpOption\Option<string>
     * @column observed_target \PhpOption\Option<string>
     * @column steps list<array<string,mixed>>
     * @column artifact_refs list<string>
     * @column image_digest \PhpOption\Option<string>
     * @column proof_digest \PhpOption\Option<string>
     * @column status \Domain\Toolkits\Enums\BuildStatus
     * @column ended_at \PhpOption\Option<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'lease_hash' => OptionCast::class,
            'lease_until' => OptionCast::class,
            'observed_target' => OptionCast::class,
            'steps' => 'array',
            'artifact_refs' => 'array',
            'image_digest' => OptionCast::class,
            'proof_digest' => OptionCast::class,
            'status' => BuildStatus::class,
            'dropped_bytes' => 'integer',
            'dropped_lines' => 'integer',
            'ended_at' => OptionCast::class,
        ];
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitAttemptResource
    {
        return ToolkitAttemptResource::from($this);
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
