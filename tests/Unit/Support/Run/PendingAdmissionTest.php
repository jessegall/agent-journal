<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Run;

use App\Support\Run\PendingAdmission;
use Tests\TestCase;

/**
 * A command runs with an environment taken from an allowlist at submission: the variables a shell needs reach it,
 * a variable only its worker holds never does.
 */
final class PendingAdmissionTest extends TestCase
{
    private const string WORKER_MARKER = 'JOURNAL_WORKER_ONLY_MARKER';

    protected function tearDown(): void
    {
        putenv(self::WORKER_MARKER);
        putenv('LC_ALL');

        parent::tearDown();
    }

    public function test_a_worker_only_variable_never_reaches_the_command(): void
    {
        putenv(self::WORKER_MARKER.'=secret');
        putenv('LC_ALL=C.UTF-8');

        $environment = PendingAdmission::childEnvironment();

        $this->assertSame(
            [false, true, 'C.UTF-8'],
            [array_key_exists(self::WORKER_MARKER, $environment), isset($environment['PATH']), $environment['LC_ALL']],
        );
    }
}
