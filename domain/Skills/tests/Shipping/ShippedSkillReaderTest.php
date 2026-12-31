<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Shipping;

use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Shipping\ShippedSkillReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShippedSkillReader::class)]
final class ShippedSkillReaderTest extends EngineTestCase
{
    public function test_the_skill_on_transcripts_is_read_on_its_words(): void
    {
        $rows = $this->shipped('transcripts')->triggers;

        $this->assertEquals(
            [[
                'key' => 'message.word',
                'words' => ['transcript', 'transcription'],
                'senders' => [],
                'builtIn' => true,
                'features' => [],
            ]],
            $rows,
        );
    }

    public function test_a_language_file_of_another_language_adds_its_words(): void
    {
        $this->app->make('translation.loader')->addPath(base_path('tests/Fixtures/SkillWords'));

        $rows = $this->shipped('transcripts')->triggers;

        $this->assertSame(['transcript', 'transcription', 'verslag'], $rows[0]['words']);
    }

    public function test_a_folder_of_language_files_that_is_not_there_adds_no_words(): void
    {
        $this->app->make('translation.loader')->addPath(base_path('tests/Fixtures/no-such-folder'));

        $this->assertSame(['transcript', 'transcription'], $this->shipped('transcripts')->triggers[0]['words']);
    }

    /**
     * The skill as this version ships it under the key.
     */
    private function shipped(string $key): ShippedSkillData
    {
        $skills = $this->app->make(ShippedSkillReader::class)->all();

        return array_find($skills, static fn (ShippedSkillData $skill): bool => $skill->key === $key);
    }
}
