<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('resources/terminal/lib/menu.sh')]
final class MenuScriptTest extends EngineTestCase
{
    #[TestWith([''], 'newer jq')]
    #[TestWith(['/opt/jq-1.6'], 'jq 1.6')]
    public function test_only_values_that_say_so_finish_the_work_of_a_screen(string $folder): void
    {
        $values = tempnam(sys_get_temp_dir(), 'values');
        $environment = ['JOURNAL_BUNDLE' => resource_path('terminal')];

        if ($folder !== '') {
            $this->assertSame('jq-1.6', trim(Process::run(["{$folder}/jq", '--version'])->output()));
            $environment['PATH'] = "{$folder}:".getenv('PATH');
        }

        $finishes = static fn (): bool => Process::env($environment)
            ->run(['sh', '-c', '. "$JOURNAL_BUNDLE/lib/menu.sh"; is_work_finished "$1"', 'sh', $values])
            ->successful();

        File::put($values, '');
        $this->assertFalse($finishes());

        File::put($values, '{"finished":"no"}');
        $this->assertFalse($finishes());

        File::put($values, '{"finished":"yes"}');
        $this->assertTrue($finishes());

        File::delete($values);
    }
}
