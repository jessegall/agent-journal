<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Texts\MarkdownFileName;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkdownFileName::class)]
final class MarkdownFileNameTest extends EngineTestCase
{
    public function test_a_title_downloads_as_its_slug_with_the_markdown_extension(): void
    {
        $this->assertSame('release-notes.md', MarkdownFileName::of('Release notes'));
    }

    public function test_a_title_without_letters_or_numbers_downloads_as_a_plain_name_not_a_hidden_file(): void
    {
        $this->assertSame('file.md', MarkdownFileName::of('???'));
        $this->assertSame('file.md', MarkdownFileName::of('  “” '));
    }
}
