<?php

declare(strict_types=1);

namespace Tests\Support\Terminal;

use Illuminate\Support\Facades\File;

/**
 * Has the scripts of a test end only the programs of that test as what a command left without its mark, as other tests
 * and programs run beside it in the same container.
 */
trait LimitsOrphans
{
    /**
     * Has every program whose command line does not hold the words count as one of the container itself, and looks twice
     * within a moment.
     *
     * @param  string  $bundle  the folder with the scripts
     * @param  string  $words
     */
    private function limitOrphansTo(string $bundle, string $words): void
    {
        File::append("{$bundle}/lib/end-orphans.sh", <<<SH

            is_service() {
                ! tr '\\000' ' ' < "/proc/\$1/cmdline" | grep -Fq -e '{$words}'
            }
            LOOK_SECONDS=0.2

            # Only a command of this test has a start: those of the tests that run beside it are in the same container.
            print_start_of() {
                [ "\$1" -eq 1 ] || tr '\\000' '\\n' < "/proc/\$1/environ" | grep -Fq -e '{$bundle}' || return 0
                print_numbers "\$1" | cut -d ' ' -f 5
            }

            SH);
    }

    /**
     * Has a program count as left behind at once: a sweep leaves one of the last seconds for the next time, as the
     * clocks of commands count whole seconds.
     */
    private function sweepRecentStartsIn(string $bundle): void
    {
        File::append("{$bundle}/lib/end-orphans.sh", "CLOCK_SECONDS=-10\n");
    }
}
