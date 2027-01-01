<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Toolkits\Support\DockerfileLines;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockerfileLines::class)]
final class DockerfileLinesTest extends EngineTestCase
{
    #[DataProvider('refused')]
    public function test_lines_that_do_more_than_add_to_the_image_are_refused(string $lines, string $instruction): void
    {
        $this->assertEquals(new Some($instruction), DockerfileLines::refusedIn($lines));
    }

    /**
     * Lines with the instruction each is refused for.
     *
     * @return array<string, array{string, string}>
     */
    public static function refused(): array
    {
        return [
            'another image' => ['FROM alpine', 'FROM'],
            'in lower case' => ["RUN true\n  from alpine", 'FROM'],
            'split by a line break' => ["FR\\\nOM alpine", 'FROM'],
            'split around a comment' => ["FR\\\n# so\n\nOM alpine", 'FROM'],
            'run later' => ['ONBUILD RUN true', 'ONBUILD'],
            'how it starts' => ['ENTRYPOINT ["/bin/sh"]', 'ENTRYPOINT'],
            'a health check' => ['HEALTHCHECK CMD true', 'HEALTHCHECK'],
            'a label of the journal' => ['LABEL a=b "journal.protected"=x', 'LABEL journal.'],
            'a label named by a variable' => ['LABEL $NAME=x', 'LABEL journal.'],
            'a line that goes on' => ['RUN true \\', '\\'],
            'after two backslashes' => ["RUN echo \\\\\nFROM other", 'FROM'],
            'split after two backslashes' => ["RUN echo \\\\\nFR\\\nOM other", 'FROM'],
            'after a lone carriage return' => ["RUN echo \\\r# x\rFROM other", 'FROM'],
            'behind a space that is not plain' => ["\u{00A0}# x \\\nFROM other", 'non-ASCII characters'],
            'spelled with a letter that only looks plain' => ["HEALTHCHEC\u{212A} CMD true", 'non-ASCII characters'],
        ];
    }

    public function test_a_letter_that_only_looks_plain_is_told_apart(): void
    {
        $this->assertTrue(DockerfileLines::holdsOtherSigns("RUN echo \u{212A}"));
        $this->assertFalse(DockerfileLines::holdsOtherSigns('RUN echo K'));
    }

    public function test_ordinary_lines_may_run(): void
    {
        $lines = "# FROM here\nRUN apt-get update \\\n && apt-get install -y jq\nLABEL team=tools\nENV A=b";

        $this->assertEquals(new None(), DockerfileLines::refusedIn($lines));
    }
}
