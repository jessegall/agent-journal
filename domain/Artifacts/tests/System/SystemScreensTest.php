<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\System;

use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\System\SystemScreens;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemScreens::class)]
final class SystemScreensTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDesignSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    /**
     * @param  string  $file
     * @param  string  $text
     * @param  string  $rule
     * @return void
     */
    #[DataProvider('refusedFiles')]
    public function test_a_later_version_keeps_to_the_same_limits(string $file, string $text, string $rule): void
    {
        $person = $this->actingOwner();
        $id = $this->systemOf($person);

        try {
            $this->publish($person, $id, 1, [['path' => $file, 'text' => $text]]);

            $this->fail('The version was taken.');
        } catch (ArtifactRefused $refusal) {
            $this->assertSame($rule, $refusal->refusal);
        }

        $this->assertSame(1, Artifact::query()->findOrFail($id)->version);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function refusedFiles(): array
    {
        return [
            'a line added behind line 600' => [
                'README.md',
                str_repeat("- One.\n", 601),
                'artifact.rules_too_many_lines',
            ],
            'letters nobody sees' => ['README.md', "- Use blue.\u{200B}", 'artifact.rules_hidden'],
            'values that are too large' => [
                'tokens.json',
                '{"name":"'.str_repeat('a', 257 * 1024).'"}',
                'artifact.file_too_large',
            ],
            'a stylesheet over 1 MB' => [
                'components/bundle.css',
                str_repeat(' ', 1024 * 1024 + 1),
                'artifact.file_too_large',
            ],
            'a stylesheet with too many parts' => [
                'components/bundle.css',
                str_repeat(';', 500_001),
                'artifact.bundle_too_complex',
            ],
        ];
    }
}
