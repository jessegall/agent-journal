<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Dto;

use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Dto\LinkFile;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkFile::class)]
final class LinkFileTest extends EngineTestCase
{
    private const string ID = '01MAHFKM28G9R3SVPBA2RK6HR5';

    #[TestWith(['log.txt', 'log.txt'])]
    #[TestWith(['.htaccess', 'htaccess'])]
    #[TestWith(['../../etc/passwd', 'passwd'])]
    #[TestWith(['..\\windows\\win.ini', 'win.ini'])]
    #[TestWith(["a\n[inbox=1].txt", 'a inbox=1 .txt'])]
    public function test_a_file_keeps_its_name_alone(string $given, string $expected): void
    {
        $files = LinkFile::listOf($this->change([[
            'id' => self::ID,
            'name' => $given,
            'size' => 3,
        ]]));

        $this->assertSame([$expected], array_column($files, 'name'));
    }

    public function test_what_is_not_told_whole_is_left_out_and_ten_files_cross_at_most(): void
    {
        $file = [
            'id' => self::ID,
            'name' => 'log.txt',
            'size' => 3,
        ];

        $wrong = [
            'log.txt',
            [
                ...$file,
                'id' => '../up',
            ],
            [
                ...$file,
                'name' => 7,
            ],
            [
                ...$file,
                'size' => '3',
            ],
            ['size' => 1],
        ];

        $many = array_map(
            static fn (int $number): array => [
                ...$file,
                'id' => substr(self::ID, 0, 24).$number,
            ],
            range(10, 30),
        );

        $this->assertSame([], LinkFile::listOf($this->change($wrong)));
        $this->assertSame([], LinkFile::listOf($this->change('log.txt')));
        $this->assertCount(10, LinkFile::listOf($this->change($many)));
    }

    /**
     * A message with what is sent about its files.
     */
    private function change(mixed $files): ChangeData
    {
        return new ChangeData(1, 'message.written', files: $files);
    }
}
