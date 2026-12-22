<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use Domain\Plugins\Models\Concerns\Api\PluginReleaseRelationApi;
use Domain\Plugins\Resources\PluginReleaseResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * One exact release of a plugin, pinned by its digest, with the capabilities the journal owner approved. It never
 * changes once it is there.
 */
#[Table('plugin_releases')]
final class PluginRelease extends ChildModel
{
    use PluginReleaseRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'manifest' => 'array',
            'capabilities' => 'array',
            'approved_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Relations ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginReleaseResource
    {
        return PluginReleaseResource::from($this);
    }
}
