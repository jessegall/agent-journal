<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\Option;
use Domain\Plugins\Models\Concerns\Api\PluginFileListRelationApi;
use Domain\Plugins\Resources\PluginFileListResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The names of the files a plugin last read in a project, by which its folders are counted.
 *
 * @property string $id
 * @property string $plugin_id
 * @property string $project_plugin_id
 * @property string $packed_paths
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProjectPlugin $projectPlugin
 * @property-read Plugin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('plugin_file_lists')]
final class PluginFileList extends ChildModel
{
    use PluginFileListRelationApi;

    /**
     * The names are for the plugin's page of the project alone.
     *
     * @var list<string>
     */
    protected $hidden = ['packed_paths'];

    // ----------[ Constructors ]----------

    /**
     * The files a plugin read in the project for the first time.
     *
     * @param  ProjectPlugin  $choice
     * @param  list<string>  $paths
     * @return self
     */
    public static function createFor(ProjectPlugin $choice, array $paths): self
    {
        $list = new self();

        $list->plugin_id = $choice->plugin_id;
        $list->project_plugin_id = $choice->id;

        $list->keep($paths);

        return $list;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the paths in place of the ones it has.
     *
     * @param  list<string>  $paths
     */
    public function keep(array $paths): void
    {
        $this->packed_paths = base64_encode((string) gzencode(implode("\n", $paths)));

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * The plugin in the project the files are of.
     *
     * @return BelongsTo<ProjectPlugin, $this>
     */
    public function projectPlugin(): BelongsTo
    {
        return $this->belongsTo(ProjectPlugin::class);
    }

    /**
     * {@inheritDoc}
     *
     * @return BelongsTo<Plugin, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    // ----------[ Getters ]----------

    /**
     * The paths of the files, relative to the project.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        $unpacked = (string) gzdecode((string) base64_decode($this->packed_paths, true));

        return Option::fromValue($unpacked)->map(explode("\n", ?))->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginFileListResource
    {
        return PluginFileListResource::from($this);
    }
}
