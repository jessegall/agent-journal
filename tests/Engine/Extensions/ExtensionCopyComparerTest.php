<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Console\ExtensionCopyComparer;
use App\Engine\Extensions\Trial\CopyReader;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionCopyComparer::class)]
final class ExtensionCopyComparerTest extends EngineTestCase
{
    #[WritesRecords('a migration row of an extension that is not installed, which no command makes')]
    public function test_what_came_into_being_after_the_snapshot_is_listed(): void
    {
        $before = $this->app->make(CopyReader::class)->snapshot()->encode();

        DB::statement('create table box_labels (id int)');

        DB::table('migrations')->insert([
            'migration' => '2027_01_01_000000_create_box_labels_table',
            'batch' => 1,
        ]);

        [$code, $output] = $this->compare($before);

        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString("table\tbox_labels\n", $output);
        $this->assertStringContainsString("migration\t2027_01_01_000000_create_box_labels_table\n", $output);
    }

    public function test_a_change_elsewhere_is_refused(): void
    {
        $before = $this->app->make(CopyReader::class)->snapshot()->encode();

        DB::statement('alter table users add column spy text');

        [$code, $output] = $this->compare($before);

        $this->assertNotSame(0, $code);
        $this->assertStringContainsString("refused\tcolumn public.users.spy", $output);
    }

    /**
     * @param  string  $snapshot
     * @return array{int, string}
     */
    private function compare(string $snapshot): array
    {
        $this->forgetSharedServices();

        $stream = fopen('php://memory', 'r+');

        fwrite($stream, $snapshot);

        rewind($stream);

        $input = new ArrayInput([
            'command' => 'journal:compare-extension-copy',
            'package' => 'acme/box-labels',
        ]);

        $input->setStream($stream);

        $output = new BufferedOutput();

        $code = $this->app->make(Kernel::class)->handle($input, $output);

        return [$code, $output->fetch()];
    }
}
