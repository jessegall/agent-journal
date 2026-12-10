<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Concerns;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Resolvers\Skills\SkillResolver;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Enums\SkillOrigin;
use App\Deprecated\Skills\Exceptions\ShippedSkillReadOnly;
use App\Deprecated\Skills\Exceptions\SkillConditionInvalid;
use App\Deprecated\Skills\Exceptions\SkillMissing;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Support\MarkdownText;
use App\Deprecated\Support\Text\Data\Section;
use Illuminate\Support\Str;

/**
 * What the skill console commands share: finding a stored skill by number or key, turning a Markdown body and
 * audience flags into a draft, and the lines a save prints.
 *
 * @deprecated
 */
trait AuthorsSkills
{
    /**
     * The stored skill a number or key names; a shipped key is refused with the offer to copy it.
     *
     * @throws ShippedSkillReadOnly
     * @throws SkillMissing
     */
    private function storedSkill(string $numberOrKey, SkillCatalogue $skills): Skill
    {
        if ($this->isSkillNumber($numberOrKey)) {
            $number = (int) $numberOrKey;

            return SkillResolver::numbered($number)->refusing(SkillMissing::forNumber($number))->one()->resolve();
        }

        $key = SkillKey::fromString($numberOrKey);

        $stored = SkillResolver::withScope(fn (JournalBuilder $query) => $query->withKey($key))
            ->optional()
            ->resolve();

        if ($stored->isDefined()) {
            return $stored->get();
        }

        $this->refuseUnstoredSkill($key, $skills);
    }

    /**
     * The Markdown body a --body option names, its text or standard input when it is -, as sections: one per heading
     * at its top level, or one Instructions section when it has none.
     *
     * @return list<SectionDraft>
     */
    private function sectionsOf(string $bodyOption): array
    {
        $text = MarkdownText::body(self::bodyOf($bodyOption));
        $sections = array_filter($text->sections, fn (Section $section) => $section->level > 0);
        $headings = array_values($sections);

        if (! $this->hasHeadings($headings)) {
            return [new SectionDraft('instructions', 'Instructions', trim($text->text, "\n"))];
        }

        return self::draftTopSections($text, $headings);
    }

    private static function sectionDraftOf(Section $section, MarkdownText $text): SectionDraft
    {
        $lines = self::lines($section, $text);

        return new SectionDraft(Str::slug($section->heading), $section->heading, trim($lines, "\n"));
    }

    /**
     * The condition JSON a command names: --conditions as written, or the audience and ability flags as one all
     * group, or empty for Everyone. Mixing the two, or a flag without a value, is refused.
     *
     * @param  array<string, list<string>>  $audience  each flag's values, by condition type
     *
     * @throws SkillConditionInvalid
     */
    private function conditionOf(string|null $conditions, array $audience): string
    {
        $named = array_filter($audience, fn (array $audienceMembers) => $audienceMembers !== []);

        if ($this->hasTwoConditionSources($conditions, $named)) {
            throw SkillConditionInvalid::field(
                '--conditions',
                'cannot be mixed with audience flags; use one or the other',
            );
        }

        $this->assertAudienceHasValues($audience);

        if ($conditions !== null) {
            return $conditions;
        }

        return $this->encodedAudience($named);
    }

    /**
     * The lines a save prints: the revision saved and that publication is pending, never that an agent loaded it.
     *
     * @return list<string>
     */
    private function savedLines(SkillRevisionResult $revision): array
    {
        $skill = SkillResolver::one($revision->skillId)->resolve();

        return [
            "Skill {$revision->number} ({$skill->key}): revision {$revision->revision} saved;"
            .' publication pending.',
            ...$skill->statusLines(),
        ];
    }

    /**
     * The body a --body option names: its text, or standard input when it is -.
     */
    private static function bodyOf(string $body): string
    {
        if (self::isEmptySectionMarker($body)) {
            return (string) file_get_contents('php://stdin');
        }

        return $body;
    }

    private static function lines(Section $section, MarkdownText $text): string
    {
        if (self::hasEmptySection($section)) {
            return '';
        }

        return $text->lines($section->firstLine + 1, $section->lastLine);
    }

    /**
     * @param  non-empty-list<Section>  $headings
     * @return list<SectionDraft>
     */
    private static function draftTopSections(MarkdownText $text, array $headings): array
    {
        $levels = array_map(fn (Section $section) => $section->level, $headings);
        $top = min($levels);

        $topSections = array_filter($headings, fn (Section $section) => $section->level === $top);
        $drafts = array_map(fn (Section $section) => self::sectionDraftOf($section, $text), $topSections);

        return array_values($drafts);
    }

    /**
     * @param  array<string, list<string>>  $audience
     */
    private function assertAudienceHasValues(array $audience): void
    {
        foreach ($audience as $type => $audienceMembers) {
            if ($this->hasBlankAudienceMember($audienceMembers)) {
                throw SkillConditionInvalid::field("--{$type}", 'needs a value');
            }
        }
    }

    /**
     * @param  list<string>  $members
     */
    private function hasBlankAudienceMember(array $members): bool
    {
        return in_array('', $members, true);
    }

    /**
     * @param  array<string, list<string>>  $named
     */
    private function encodedAudience(array $named): string
    {
        $children = [];

        foreach ($named as $type => $audienceMembers) {
            $unique = array_unique($audienceMembers);

            $children[] = [
                'type' => $type,
                'version' => 1,
                'keys' => array_values($unique),
            ];
        }

        if (! $this->hasChildren($children)) {
            return '';
        }

        return json_encode(
            ['type' => 'all', 'version' => 1, 'children' => $children],
            JSON_THROW_ON_ERROR,
        );
    }

    private function refuseUnstoredSkill(SkillKey $key, SkillCatalogue $skills): never
    {
        if ($skills->find($key)->origin === SkillOrigin::Shipped) {
            throw ShippedSkillReadOnly::for($key->key);
        }

        throw SkillMissing::for($key);
    }

    /**
     * @phpstan-assert-if-true !array{} $headings
     */
    private function hasHeadings(mixed $headings): bool
    {
        return $headings !== [];
    }

    /**
     * @param  array<array-key, mixed>  $children
     *
     * @phpstan-assert-if-true !array{} $children
     */
    private function hasChildren(array $children): bool
    {
        return $children !== [];
    }

    private function isSkillNumber(string $orKey): bool
    {
        return ctype_digit($orKey);
    }

    /**
     * @param  array<array-key, mixed>  $named
     *
     * @phpstan-assert-if-true !=null $conditions
     * @phpstan-assert-if-true !=array{} $named
     */
    private function hasTwoConditionSources(string|null $conditions, array $named): bool
    {
        return $conditions !== null && $named !== [];
    }

    private static function isEmptySectionMarker(string $body): bool
    {
        return $body === '-';
    }

    private static function hasEmptySection(Section $section): bool
    {
        return $section->lastLine <= $section->firstLine;
    }
}
