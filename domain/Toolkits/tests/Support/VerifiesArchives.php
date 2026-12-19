<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Testing\NamedHostResolver;
use Domain\Toolkits\Commands\CheckToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Data\VerifyToolkitArchiveData;
use Domain\Toolkits\Models\ToolkitArchive;
use Illuminate\Support\Facades\Http;

/**
 * Has a release archive checked over a stand-in for the site it comes from.
 */
trait VerifiesArchives
{
    use MakesArchives;

    /**
     * Serves the bytes of the archive at the link, and gives what a user fills in to have it checked.
     *
     * @param  string  $archive
     * @param  array<string, mixed>  $changes
     * @return VerifyToolkitArchiveData
     */
    protected function servedArchive(string $archive, array $changes = []): VerifyToolkitArchiveData
    {
        $bytes = (string) file_get_contents($archive);

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver(['releases.example' => ['93.184.215.14']]));

        Http::fake(['https://releases.example/*' => Http::response($bytes)]);

        return VerifyToolkitArchiveData::validateAndCreate([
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
    protected function checkedArchive(VerifyToolkitArchiveData $data): ToolkitArchive
    {
        $archive = $this->dispatch(new VerifyToolkitArchiveCommand($data));

        return ToolkitArchive::query()->findOrFail($archive->id);
    }
}
