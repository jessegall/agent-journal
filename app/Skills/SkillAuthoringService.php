<?php

declare(strict_types=1);

namespace App\Skills;

use App\Bus\ConsoleOwner;
use App\Bus\Exceptions\ConsoleOwnerMissing;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Data\SkillSection;
use App\Skills\Data\SkillWriteReceipt;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Dtos\SkillKey;
use App\Skills\Dtos\SkillRevisionRecord;
use App\Skills\Dtos\SkillRevisionView;
use App\Skills\Enums\SkillOrigin;
use App\Skills\Exceptions\ShippedSkillReadOnly;
use App\Skills\Exceptions\SkillConditionInvalid;
use App\Skills\Exceptions\SkillMissing;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Text\Data\Section;
use Closure;
use Illuminate\Support\Str;

/**
 * What every skill authoring entry point shares, on the command line and over MCP: acting as the journal owner on
 * the command line, finding a stored skill by number or key,
 * turning a Markdown body and audience flags into a draft, and the plain lines a save prints.
 */
final readonly class SkillAuthoringService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SkillResolver $skill,

        // ----------[ Dependencies ]----------

        private ConsoleOwner $console,
        private SkillRepository $skills,

    ) {}

    /**
     * Runs the work as the configured owner, then gives back the actor held before.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws ConsoleOwnerMissing
     */
    public function within(Closure $work): mixed
    {
        return $this->console->within(fn (): mixed => $work());
    }

    /**
     * The stored skill a number or key names; a shipped key is refused with the offer to copy it.
     *
     * @throws ShippedSkillReadOnly
     * @throws SkillMissing
     */
    public function storedSkill(string $numberOrKey): Skill
    {
        if ($this->isSkillNumber($numberOrKey)) {
            $number = (int) $numberOrKey;

            return $this->skill->numbered($number)->refusing(SkillMissing::forNumber($number))->one()->resolve();
        }

        $key = SkillKey::fromString($numberOrKey);

        $stored = $this->skill->withScope(fn (JournalBuilder $query) => $query->withKey($key))
            ->optional()
            ->resolve();

        if ($stored->isDefined()) {
            return $stored->get();
        }

        $this->refuseUnstoredSkill($key);
    }

    /**
     * The Markdown body a --body option names, its text or standard input when it is -, as sections: one per heading
     * at its top level, or one Instructions section when it has none.
     *
     * @return list<SectionDraft>
     */
    public function sectionsOf(string $bodyOption): array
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
    public function conditionOf(string|null $conditions, array $audience): string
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
    public function savedLines(SkillRevisionResult $revision): array
    {
        $skill = SkillResolver::one($revision->skillId)->resolve();

        return [
            "Skill {$revision->number} ({$skill->key}): revision {$revision->revision} saved;"
            .' publication pending.',
            ...$this->statusLines($skill),
        ];
    }

    /**
     * What a write answers over MCP: the request id, the saved revision and the skill's status.
     *
     * @return array<string, mixed>
     */
    public function receipt(SkillRevisionResult $savedRevision, string $requestId): array
    {
        $skill = SkillResolver::one($savedRevision->skillId)->resolve();

        return SkillWriteReceipt::from([
            'requestId' => $requestId,
            'skillId' => $savedRevision->skillId,
            'number' => $savedRevision->number,
            'key' => $skill->key,
            'revision' => $savedRevision->revision,
            'status' => $this->statusLines($skill),
        ])->toArray();
    }

    /**
     * Source, current revision, targets, availability and delivery, each on its own line.
     *
     * @return list<string>
     */
    public function statusLines(Skill $skill): array
    {
        $skill->assertHasRevision();
        $current = $skill->currentRevision;

        return [
            'Source: stored',
            "Current revision: {$current->revision}",
            'Targets: '.json_encode($current->condition, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            'Availability: '.($skill->isRetired() ? 'retired' : 'available'),
            'Delivery: not yet delivered to any agent',
        ];
    }

    /**
     * The current revision of a stored skill as a draft, the starting point of an edit.
     */
    public function currentDraft(Skill $skill): SkillDraft
    {
        $skill->assertHasRevision();
        $current = $skill->currentRevision;

        return $current->draft;
    }

    /**
     * One numbered revision of a stored skill, as a reader shows it.
     */
    public function revisionView(Skill $skill, int $number): SkillRevisionView
    {
        $revision = $skill->revisions()->atRevision($number)->firstOrFail();

        return SkillRevisionView::from([
            'revision' => $revision->revision,
            'name' => $revision->name,
            'description' => $revision->description,
            'condition' => $revision->condition,
            'sections' => array_map(
                fn (SkillSection $section) => [
                    'key' => $section->key,
                    'heading' => $section->heading,
                    'markdown' => $section->storedText(),
                ],
                $revision->sections->items(),
            ),
        ]);
    }

    /**
     * The latest revisions of a stored skill, newest first, as a history shows them.
     *
     * @return array<int, SkillRevisionRecord>
     */
    public function historyRecords(Skill $skill, int $limit): array
    {
        $history = $skill->newestRevisions($limit);

        return $history->map(self::recordOf(...))->values()->all();
    }

    private static function recordOf(SkillRevision $revision): SkillRevisionRecord
    {
        return new SkillRevisionRecord(
            revision: $revision->revision,
            name: $revision->name,
            author: "{$revision->author_type}:{$revision->author_id}",
            copiedFrom: $revision->source_key,
            savedAt: $revision->created_at,
        );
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

    /** @param array<string, list<string>> $audience */
    private function assertAudienceHasValues(array $audience): void
    {
        foreach ($audience as $type => $audienceMembers) {
            if ($this->hasBlankAudienceMember($audienceMembers)) {
                throw SkillConditionInvalid::field("--{$type}", 'needs a value');
            }
        }
    }

    /** @param list<string> $audienceMembers */
    private function hasBlankAudienceMember(array $audienceMembers): bool
    {
        return in_array('', $audienceMembers, true);
    }

    /** @param array<string, list<string>> $named */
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

    private function refuseUnstoredSkill(SkillKey $key): never
    {
        if ($this->skills->find($key)->origin === SkillOrigin::Shipped) {
            throw ShippedSkillReadOnly::for($key->key);
        }

        throw SkillMissing::for($key);
    }

    /** @phpstan-assert-if-true !array{} $headings */
    private function hasHeadings(mixed $headings): bool
    {
        return ! ($headings === []);
    }

    /**
     * @param  array<array-key, mixed>  $children
     *
     * @phpstan-assert-if-true !array{} $children
     */
    private function hasChildren(array $children): bool
    {
        return ! ($children === []);
    }

    private function isSkillNumber(string $numberOrKey): bool
    {
        return ctype_digit($numberOrKey);
    }

    /**
     * @param  array<array-key, mixed>  $named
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

    private static function hasEmptySection(\App\Support\Text\Data\Section $section): bool
    {
        return $section->lastLine <= $section->firstLine;
    }
}
