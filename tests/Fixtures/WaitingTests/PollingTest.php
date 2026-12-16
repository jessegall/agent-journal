<?php

declare(strict_types=1);

namespace Tests\Fixtures\WaitingTests;

final class PollingTest
{
    public function test_it_waits_for_a_file(): void
    {
        while (! is_file('/tmp/done')) {

            usleep(50000);
        }
    }

    public function test_it_reads_a_pipe(): void
    {
        file_get_contents('/tmp/calls');
    }
}
