<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions;

use App\Deprecated\Skills\CanonicalRenderer;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\FileMarkdownExcerptReader;

/**
 * A shipped skill names its Markdown file and renders from it: the text under the file's title as its purpose, when
 * there is any, and every ## heading of the file, in the file's order.
 */
trait AssertsShippedSkillFiles
{
    /**
     * @param  class-string<Skill>  $class
     * @param  string  $root  the folder its owner ships from: the project for core, the domain's folder for a domain
     */
    private function assertPublishesItsFile(string $class, string $root, string $file): void
    {
        $rendered = new CanonicalRenderer($this->app->make(FileMarkdownExcerptReader::class))->render(
            new $class(),
            new SkillOwner('Owner', $root, [], true),
        )->markdown;
        $source = (string) file_get_contents(base_path($file));
        preg_match('/^# [^\n]*\n(.*?)(?=^## |\z)/ms', $source, $underTitle);
        $purpose = trim($underTitle[1] ?? '');

        preg_match_all('/^## (.+)$/m', $rendered, $published);
        preg_match_all('/^## (.+)$/m', $source, $written);

        $this->assertLessThanOrEqual(80, substr_count($source, "\n"));
        $hasSteps = preg_match('/^1\. .+\R2\. /m', $source) === 1;
        $this->assertTrue($hasSteps);
        $this->assertSame($purpose === '' ? $written[1] : ['Purpose', ...$written[1]], $published[1]);
        $this->assertStringContainsString($purpose === '' ? "\n# " : $purpose, $rendered);
    }
}
