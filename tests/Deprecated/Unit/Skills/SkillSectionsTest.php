<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Skills;

use App\Deprecated\Skills\Data\SkillSection;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Dtos\SkillSectionList;
use App\Deprecated\Skills\Exceptions\SkillSourceInvalid;
use App\Deprecated\Skills\FileMarkdownExcerptReader;
use Illuminate\Support\Facades\File;
use Tests\Deprecated\TestCase;

/**
 * Sections are listed by hand or read from a file's headings, and resolve to the same list of sections either way.
 */
final class SkillSectionsTest extends TestCase
{
    public function test_listed_sections_resolve_as_given_in_order(): void
    {
        $first = SkillSection::text('first', 'First', 'One.');
        $second = SkillSection::text('second', 'Second', 'Two.');

        $resolved = SkillSectionList::listed($first, $second)->resolve($this->app->make(FileMarkdownExcerptReader::class), SkillOwner::stored(), 'Guide');

        $this->assertSame([$first, $second], $resolved);
    }

    public function test_sections_from_a_file_resolve_to_what_the_heading_reader_gives(): void
    {
        $root = sys_get_temp_dir().'/skills-'.bin2hex(random_bytes(6));
        File::makeDirectory($root.'/resources/skills', recursive: true);
        File::put($root.'/resources/skills/guide.md', <<<'TEXT'
        # Guide

        Purpose.

        ## Retrying

        Again.

        TEXT);
        $owner = new SkillOwner('Guide', $root, [], true);

        try {
            $resolved = SkillSectionList::fromFile('guide.md')->resolve($this->app->make(FileMarkdownExcerptReader::class), $owner, 'Guide');
            $this->assertEquals($this->app->make(FileMarkdownExcerptReader::class)->sectionsOf('guide.md', $owner, 'Guide'), $resolved);
            $actual = array_map(fn (SkillSection $section) => $section->key, $resolved);
            $this->assertSame(
                ['purpose', 'retrying'],
                $actual,
            );

            $this->expectException(SkillSourceInvalid::class);
            SkillSectionList::fromFile('guide.md')->resolve($this->app->make(FileMarkdownExcerptReader::class), $owner, 'Other');
        } finally {
            File::deleteDirectory($root);
        }
    }
}
