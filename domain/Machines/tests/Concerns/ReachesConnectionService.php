<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Concerns;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Gives a test the two secrets of the connection service and a service that takes all it is told.
 */
trait ReachesConnectionService
{
    use EnrollsMachines;

    protected string $toService = 'secret-of-php';

    protected string $toJournal = 'secret-of-the-service';

    protected function reachConnectionService(): void
    {
        $folder = sys_get_temp_dir().'/journal-connections-'.Str::random(8);

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/to-service", $this->toService);
        File::put("{$folder}/to-journal", $this->toJournal);

        config(['journal.connection_service.secrets' => $folder]);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        Http::fake(['connections:54714/*' => Http::response('', 204)]);

        $this->fakeSecretStorage();
    }

    /**
     * The last state the service was told.
     *
     * @return array<string, mixed>
     */
    protected function toldState(): array
    {
        $sent = Http::recorded(static fn ($request): bool => str_ends_with($request->url(), '/state'))->last();

        return $sent[0]->data();
    }
}
