<?php

declare(strict_types=1);

namespace App\Skills;

use App\Bus\ConsoleOwner;
use App\Bus\Exceptions\ConsoleOwnerMissing;
use App\Resolvers\Skills\Scopes\CurrentSkillRevisionScope;
use App\Resolvers\Skills\Scopes\NumberedSkillRevisionScope;
use App\Resolvers\Skills\SkillResolver;
use App\Resolvers\Skills\SkillRevisionResolver;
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
        private ConsoleOwner $console,
        private SkillRepository $skills,
        #[Resolver]
        private SkillResolver $skillResolver,
        #[Resolver]
        private SkillRevisionResolver $skillRevisionResolver,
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
        if (ctype_digit($numberOrKey)) {
            $number = (int) $numberOrKey;

            return $this->skillResolver->numbered($number)->refusing(SkillMissing::forNumber($number))->one()->resolve();
        }

        $key = SkillKey::fromString($numberOrKey);

        $stored = $this->skillResolver->withScope(fn (JournalBuilder $query) => $query->withKey($key))
            ->optional()
            ->resolve();

        if ($stored->isDefined()) {
            return $stored->get();
        }

        if ($this->skills->find($key)->origin === SkillOrigin::Shipped) {
            throw ShippedSkillReadOnly::for($key->key);
        }

        throw SkillMissing::for($key);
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

        if ($headings === []) {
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

        if ($conditions !== null && $named !== []) {
            throw SkillConditionInvalid::field(
                '--conditions',
                'cannot be mixed with audience flags; use one or the other',
            );
        }

        foreach ($audience as $type => $audienceMembers) {
            if (in_array('', $audienceMembers, true)) {
                throw SkillConditionInvalid::field("--{$type}", 'needs a value');
            }
        }

        if ($conditions !== null) {
            return $conditions;
        }

        $children = [];

        foreach ($named as $type => $audienceMembers) {
            $unique = array_unique($audienceMembers);

            $children[] = [
                'type' => $type,
                'version' => 1,
                'keys' => array_values($unique),
            ];
        }

        if ($children === []) {
            return '';
        }

        return json_encode(
            ['type' => 'all', 'version' => 1, 'children' => $children],
            JSON_THROW_ON_ERROR,
        );
    }

    /**
     * The lines a save prints: the revision saved and that publication is pending, never that an agent loaded it.
     *
     * @return list<string>
     */
    public function savedLines(SkillRevisionResult $revision): array
    {
        $skill = $this->skillResolver->oneById($revision->skillId)->resolve();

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
        $skill = $this->skillResolver->oneById($savedRevision->skillId)->resolve();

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
        $current = $this->skillRevisionResolver->withScope(new CurrentSkillRevisionScope($skill))->one()->resolve();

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
        $current = $this->skillRevisionResolver->withScope(new CurrentSkillRevisionScope($skill))->one()->resolve();

        return $current->draft;
    }

    /**
     * One numbered revision of a stored skill, as a reader shows it.
     */
    public function revisionView(Skill $skill, int $number): SkillRevisionView
    {
        $revision = $this->skillRevisionResolver->withScope(new NumberedSkillRevisionScope($skill, $number))
            ->one()
            ->resolve();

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
        $history = $this->skillRevisionResolver->withScope(fn (JournalBuilder $query) => $this->newest($query, $skill, $limit))
            ->many()
            ->resolve();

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
        if ($body === '-') {
            return (string) file_get_contents('php://stdin');
        }

        return $body;
    }

    private static function lines(Section $section, MarkdownText $text): string
    {
        if ($section->lastLine <= $section->firstLine) {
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
     * @param  JournalBuilder<SkillRevision>  $query
     */
    private function newest(JournalBuilder $query, Skill $skill, int $limit): void
    {
        $query->ofSkill($skill)->newestRevisionFirst()->limit($limit);
    }
}
