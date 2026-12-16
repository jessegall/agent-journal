<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Archives\Contracts\HostResolver;
use Domain\Toolkits\Commands\CheckToolkitArchive\CheckToolkitArchiveCommand;
use Domain\Toolkits\Data\CheckToolkitArchiveData;
use Domain\Toolkits\Models\ToolkitArchive;
use Illuminate\Support\Facades\Http;

/**
 * Has a release archive checked over a stand-in for the site it comes from.
 */
trait ChecksArchives
{
    use MakesArchives;

    /**
     * Serves the bytes of the archive at the link, and gives what a person fills in to have it checked.
     *
     * @param  string  $archive
     * @param  array<string, mixed>  $changes
     * @return CheckToolkitArchiveData
     */
    protected function servedArchive(string $archive, array $changes = []): CheckToolkitArchiveData
    {
        $bytes = (string) file_get_contents($archive);

        $this->app->instance(HostResolver::class, new NamedHosts(['releases.example' => ['93.184.215.14']]));
        Http::fake(['https://releases.example/*' => Http::response($bytes)]);

        return CheckToolkitArchiveData::from([
            'name' => 'DuckDB',
            'url' => 'https://releases.example/duckdb.zip',
            'sha256' => hash('sha256', $bytes),
            'platform' => 'linux/arm64',
            'programs' => [
                [
                    'member' => 'duckdb',
                    'command' => 'duckdb',
                    'arguments' => '--version',
                ],
            ],
            ...$changes,
        ]);
    }

    /**
     * The archive after its check.
     */
    protected function checkedArchive(CheckToolkitArchiveData $data): ToolkitArchive
    {
        $archive = $this->dispatch(new CheckToolkitArchiveCommand($data));

        return ToolkitArchive::query()->findOrFail($archive->id);
    }
}
