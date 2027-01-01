<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Drivers\Data\HookResponseData;
use App\Engine\Sessions\Data\HookEventData;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\HookWait;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\WritesRecords;

/**
 * Seeds hook events for tests that exercise the worker without calling Rust.
 */
trait SeedsHookEvents
{
    /**
     * Adds a queued hook the worker can handle.
     */
    public function seedHookEvent(string $actorId, HookEvent $event): void
    {
        $stored = HookEventData::from([
            'call' => $event->payload,
            'response' => HookResponseData::of($event->response),
            'textKeys' => $event->textKeys,
            'segments' => $event->segments,
            'cameAt' => $event->wait->map(static fn (HookWait $wait): int => $wait->cameAt),
            'waitedMs' => $event->wait->map(static fn (HookWait $wait): int => $wait->milliseconds),
            'line' => $event->line,
        ]);

        $this->seedHookPayload($actorId, $event->hookId, $event->runId, $stored->toJson());
    }

    /**
     * Adds the serialized payload of a queued hook or shell report.
     */
    #[WritesRecords('Provides the queue row that only the Rust program writes in production.')]
    protected function seedHookPayload(string $actorId, string $hookId, string $runId, string $payload): void
    {
        $encrypter = app(StringEncrypter::class);

        DB::table('hook_events')->insert([
            'hook_id' => $hookId,
            'run_id' => $runId,
            'actor_id' => $actorId,
            'payload' => $encrypter->encryptString($payload),
            'created_at' => CarbonImmutable::now(),
        ]);
    }
}
