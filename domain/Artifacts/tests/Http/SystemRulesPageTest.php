<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\UseDesignSystemVersion\UseDesignSystemVersionCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Data\UseSystemVersionData;
use Domain\Artifacts\Http\Pages\SystemRulesPage;
use Domain\Artifacts\Tests\Support\SeedsShownSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemRulesPage::class)]
final class SystemRulesPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsShownSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_the_rules_offer_the_yes_and_then_the_newer_version_with_what_changed(): void
    {
        $owner = $this->actingOwner();
        $artifactId = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($artifactId)));

        $this->get(route('artifacts.rules', $artifactId))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('artifacts/SystemRules')
                ->where('standing.state', __('artifacts.system.needs_approval'))
                ->where('standing.action.label', __('artifacts.system.use_rules'))
                ->where('standing.action.version', 1)
                ->where('standing.changes', null)
                ->where('rules.html', static fn (string $html): bool => str_contains($html, '<li>One button leads.</li>')),
        );

        $this->dispatch(new ApproveDesignSystemRulesCommand($artifactId, ApproveRulesData::new(1)));

        $this->publishNewRules($owner, $artifactId, 1);

        $this->get(route('artifacts.rules', $artifactId))->assertInertia(
            fn (AssertableInertia $page) => $page->where('standing.action.version', 2)
                ->where('standing.notice', __('artifacts.system.you_use', ['version' => 1]))
                ->where('standing.asks', true)
                ->where('standing.changes.lines.0.change', 'removed'),
        );

        $this->dispatch(new UseDesignSystemVersionCommand($artifactId, UseSystemVersionData::new(2)));
        $this->dispatch(new ApproveDesignSystemRulesCommand($artifactId, ApproveRulesData::new(2)));

        $this->get(route('artifacts.rules', $artifactId))->assertInertia(
            fn (AssertableInertia $page) => $page->where('standing.action', null)
                ->where('standing.state', __('artifacts.system.follows'))
                ->where('standing.changes', null),
        );
    }

    public function test_one_who_may_not_say_yes_gets_no_press(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));

        $this->actor();

        $this->get(route('artifacts.rules', $id))->assertInertia(
            fn (AssertableInertia $page) => $page->where('standing.action', null)->where('standing.asks', false),
        );
    }
}
