<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Support\DemoDockerfile;
use Domain\Demos\Support\DemoRuntime;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DemoDockerfile::class)]
final class DemoDockerfileTest extends EngineTestCase
{
    public function test_the_three_lines_give_the_command(): void
    {
        $file = '# a shop'."\n".'FROM '.DemoRuntime::IMAGE."\n\nCOPY . /app\nCMD [\"node\", \"/app/shop.js\"]\n";

        $this->assertSame(['node', '/app/shop.js'], DemoDockerfile::commandOf($file));
    }

    public function test_the_image_is_the_one_the_journal_itself_pins(): void
    {
        $this->assertStringContainsString('FROM '.DemoRuntime::IMAGE, file_get_contents(base_path('.docker/app/Dockerfile')));
    }

    #[DataProvider('refusedFiles')]
    public function test_any_other_line_is_refused_with_its_number(string $file, int $line): void
    {
        try {
            DemoDockerfile::commandOf(str_replace('IMAGE', DemoRuntime::IMAGE, $file));

            $this->fail('The file was accepted.');
        } catch (DemoRefused $refused) {
            $this->assertStringContainsString(__('demos.refusals.dockerfile', [
                'line' => $line,
                'reason' => '',
            ]), $refused->getMessage());
        }
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function refusedFiles(): array
    {
        return [
            'another image' => ["FROM alpine\n", 1],
            'a run line' => ["FROM IMAGE\nRUN npm install\n", 2],
            'a shell command' => ["FROM IMAGE\nCOPY . /app\nCMD node shop.js\n", 3],
            'a fourth instruction' => ["FROM IMAGE\nCOPY . /app\nCMD [\"node\"]\nEXPOSE 80\n", 4],
            'no command' => ["FROM IMAGE\nCOPY . /app", 2],
        ];
    }
}
