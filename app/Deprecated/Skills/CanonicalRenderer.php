<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Data\SkillSection;
use App\Deprecated\Skills\Dtos\RenderedSkill;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Exceptions\SkillDeclarationInvalid;
use Symfony\Component\Yaml\Yaml;
use App\Deprecated\Skills\FileMarkdownExcerptReader;

/**
 * Renders a skill to one canonical Markdown text: YAML front matter with its key and description, its name as the
 * title, then each section's heading and body in declared order, with LF line ends and one final newline. Every check
 * runs before any text is returned.
 *
 * @deprecated
 */
final readonly class CanonicalRenderer
{
    private const int MOST_SECTIONS = 64;

    private const int MOST_DESCRIPTION_BYTES = 1_024;

    private const int MOST_BYTES = 262_144;

    public function __construct(
        private FileMarkdownExcerptReader $pieces,
    ) {}

    public function render(Skill $skill, SkillOwner $owner): RenderedSkill
    {
        $key = SkillKey::fromString($skill->key());
        $sections = $skill->sections()->resolve($this->pieces, $owner, $skill->name());
        $this->validateSections($key, $sections);
        $this->assertValidDescription($key, $skill->description());

        $markdown = $this->markdown($skill, $key, $sections, $owner);

        $this->assertValidMarkdown($key, $markdown);
        $digest = hash('sha256', $markdown);

        return new RenderedSkill($key, $markdown, $digest);
    }

    /**
     * @param  list<SkillSection>  $sections
     */
    private function validateSections(SkillKey $key, array $sections): void
    {
        if ($this->hasInvalidSectionCount($sections)) {
            throw SkillDeclarationInvalid::sectionCount($key->key, count($sections), self::MOST_SECTIONS);
        }

        $seen = [];

        foreach ($sections as $section) {
            if ($this->hasDuplicateSection($section, $seen)) {
                throw SkillDeclarationInvalid::sectionKeyTwice($key->key, $section->key);
            }

            $seen[] = $section->key;
        }
    }

    private function assertValidDescription(SkillKey $key, string $description): void
    {
        if (! $this->hasUtf8Description($description)) {
            throw SkillDeclarationInvalid::encoding($key->key);
        }

        if ($this->hasInvalidDescriptionSize($description)) {
            throw SkillDeclarationInvalid::descriptionLength($key->key, self::MOST_DESCRIPTION_BYTES);
        }
    }

    private function bodyOf(SkillSection $section, SkillOwner $owner): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $section->body($this->pieces, $owner)), "\n");
    }

    /** @param list<SkillSection> $sections */
    private function markdown(Skill $skill, SkillKey $key, array $sections, SkillOwner $owner): string
    {
        $header = Yaml::dump(['name' => $key->key, 'description' => $skill->description()]);
        $frontMatter = rtrim($header, "\n");

        $sectionTexts = array_map(fn (SkillSection $section) => <<<SECTION


            ## {$section->heading}

            {$this->bodyOf($section, $owner)}
            SECTION, $sections);

        $body = implode('', $sectionTexts);

        $page = <<<MARKDOWN
            ---
            {$frontMatter}
            ---

            # {$skill->name()}{$body}
            MARKDOWN;

        $normalised = str_replace(["\r\n", "\r"], "\n", $page);

        return rtrim($normalised, "\n")."\n";
    }

    private function assertValidMarkdown(SkillKey $key, string $markdown): void
    {
        if (! $this->hasUtf8Markdown($markdown)) {
            throw SkillDeclarationInvalid::encoding($key->key);
        }

        if ($this->exceedsSkillSizeLimit($markdown)) {
            throw SkillDeclarationInvalid::tooLarge($key->key, self::MOST_BYTES);
        }
    }

    /**
     * @param  array<array-key, mixed>  $sections
     *
     * @phpstan-assert-if-false !=array{} $sections
     */
    private function hasInvalidSectionCount(array $sections): bool
    {
        return $sections === [] || count($sections) > self::MOST_SECTIONS;
    }

    /** @param  array<array-key, mixed>  $seen */
    private function hasDuplicateSection(SkillSection $section, array $seen): bool
    {
        return in_array($section->key, $seen, true);
    }

    private function hasUtf8Description(string $description): bool
    {
        return (bool) (mb_check_encoding($description, 'UTF-8'));
    }

    /** @phpstan-assert-if-false !='' $description */
    private function hasInvalidDescriptionSize(string $description): bool
    {
        return $description === '' || strlen($description) > self::MOST_DESCRIPTION_BYTES;
    }

    private function hasUtf8Markdown(string $markdown): bool
    {
        return (bool) (mb_check_encoding($markdown, 'UTF-8'));
    }

    private function exceedsSkillSizeLimit(string $markdown): bool
    {
        return strlen($markdown) > self::MOST_BYTES;
    }
}
