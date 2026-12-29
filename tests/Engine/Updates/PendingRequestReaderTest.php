<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Updates\PendingRequestReader;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PendingRequestReader::class)]
final class PendingRequestReaderTest extends EngineTestCase
{
    public function test_a_request_is_pending_while_it_waits_and_once_the_updater_reports_it_taken(): void
    {
        $folder = $this->folder();

        File::put("{$folder}/requests/docker-memory", "12288\n");

        $this->assertSame('12288', $this->pendingText('docker-memory'));

        File::delete("{$folder}/requests/docker-memory");
        File::put("{$folder}/reports/taken-docker-memory", "10240 1700000000\n");

        $this->assertSame('10240', $this->pendingText('docker-memory'));
        $this->assertSame(1700000000, $this->takenAt('docker-memory'));
    }

    public function test_nothing_is_pending_without_a_request_or_with_half_a_report(): void
    {
        $folder = $this->folder();

        $this->assertSame('', $this->pendingText('request'));

        File::put("{$folder}/reports/taken-request", "yes\n");

        $this->assertSame('', $this->pendingText('request'));
    }

    /**
     * The line of the pending request of that name; empty without one.
     */
    private function pendingText(string $name): string
    {
        return $this->app->make(PendingRequestReader::class)->of($name)->map(static fn ($request): string => $request->text)
            ->getOrElse('');
    }

    /**
     * When the pending request of that name was made, in seconds.
     */
    private function takenAt(string $name): int
    {
        return $this->app->make(PendingRequestReader::class)->of($name)->get()->at->getTimestamp();
    }

    /**
     * A new folder of requests and reports, removed with the test.
     */
    private function folder(): string
    {
        $folder = sys_get_temp_dir().'/journal-pending-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/requests");
        File::ensureDirectoryExists("{$folder}/reports");
        config(['journal.updates.folder' => $folder]);
        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        return $folder;
    }
}
