<?php

declare(strict_types=1);

namespace Tests\Support\Assertions;

use App\Skills\CanonicalRenderer;
use App\Skills\Contracts\Skill;
use App\Skills\MarkdownParts;
use App\Values\SkillOwner;

/**
 * A shipped skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
trait AssertsShippedSkillFiles
{
    /**
     * @param  class-string<Skill>  $class
     * @param  string  $root  the folder its owner ships from: the project for core, the domain's folder for a domain
     */
    private function assertPublishesItsFile(string $class, string $purpose, string $root, string $file): void
    {
        $rendered = new CanonicalRenderer($this->app->make(MarkdownParts::class))->render(
            new $class(),
            new SkillOwner('Owner', $root, [], true),
        )->markdown;

        preg_match_all('/^## (.+)$/m', $rendered, $published);
        preg_match_all('/^## (.+)$/m', (string) file_get_contents(base_path($file)), $written);

        $this->assertSame($purpose === '' ? $written[1] : ['Purpose', ...$written[1]], $published[1]);
        $this->assertStringContainsString($purpose === '' ? "\n# " : <<<TEXT
        ## Purpose

        {$purpose}

        TEXT, $rendered);
    }
}
