<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Exceptions\DriverUnreachable;
use App\Drivers\UnixSocket;
use Illuminate\Support\Sleep;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UnixSocket::class)]
final class UnixSocketTest extends EngineTestCase
{
    public function test_a_missing_socket_is_refused_after_fakeable_waits(): void
    {
        Sleep::fake(syncWithCarbon: true);

        $socketPath = storage_path('framework/testing/missing-driver-'.uniqid().'.sock');

        try {
            (new UnixSocket($socketPath))->stream();
            $this->fail('A missing socket should be refused.');
        } catch (DriverUnreachable $exception) {
            $this->assertSame(DriverUnreachable::at($socketPath)->getMessage(), $exception->getMessage());
        }

        Sleep::assertSleptTimes(300);
    }
}
