<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Skills;

use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Data\ProviderKey;
use App\Deprecated\Skills\Data\SkillAvailability;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Data\SkillSection;
use App\Deprecated\Skills\Data\StartProfile;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Enums\ConditionOutcome;
use App\Deprecated\Skills\Exceptions\SkillKeyInvalid;
use App\Deprecated\Skills\Support\Reads\Data\MarkdownExcerpt;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * The public seams of skills: domains and modules declare skills and condition types through exported contracts,
 * while the renderer, sources, publisher and driver adapters stay Core's own.
 */
final class SkillContractsTest extends TestCase
{
    private const string PLANS_SELECTOR = 'plans.md > Failure > Retry';

    private const string PLAN_PURPOSE = 'A plan orders the work.';

    public function test_a_skill_key_shares_the_stable_key_grammar_and_knows_its_reserved_prefixes(): void
    {
        $this->assertTrue(SkillKey::fromString('journal-plans')->isFirstParty());
        $this->assertTrue(SkillKey::fromString('user-review-notes')->isUserAuthored());
        $this->assertTrue(SkillKey::fromString('notes-daily')->hasPrefix('notes'));
        $this->assertFalse(SkillKey::fromString('notesy-daily')->hasPrefix('notes'));

        $this->expectException(SkillKeyInvalid::class);

        SkillKey::fromString('Journal_Plans');
    }

    public function test_sections_and_excerpts_keep_what_they_were_built_with_and_everyone_matches(): void
    {
        $piece = MarkdownExcerpt::heading('plans.md', ['Failure', 'Retry']);
        $section = SkillSection::markdown('phases', 'Working a phase', $piece);
        $context = new SkillRecipient(
            TestActorFactory::agentIdentity(3),
            TestId::of(4),
            'main',
            StartProfile::from(['snapshot' => null, 'availability' => SkillAvailability::everything()]),
            DriverKey::fromString('codex'),
            ProviderKey::fromString('openai'),
        );

        $this->assertSame(self::PLANS_SELECTOR, $piece->selector());
        $this->assertTrue(MarkdownExcerpt::body('plans.md')->isWholeBody());
        $this->assertSame($piece, $section->content);
        $this->assertSame(self::PLAN_PURPOSE, SkillSection::text('purpose', 'Plans', self::PLAN_PURPOSE)->content);
        $this->assertSame(ConditionOutcome::Match, SkillConditionFactory::everyone()->evaluate($context)->outcome);
        $this->assertTrue($context->profile->isProfileFree());
    }
}
