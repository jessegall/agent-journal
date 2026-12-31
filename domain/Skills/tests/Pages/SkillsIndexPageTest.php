<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Publishing\PublicationReviewDialog;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DraftSkill\DraftSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Http\Pages\SkillsIndexPage;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillsIndexPage::class)]
final class SkillsIndexPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_skills_show_newest_number_first(): void
    {
        $this->skill('Messages');

        $newest = $this->skill('Tasks');

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Skills')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_review_changes_is_read_only_when_it_opens_and_names_each_agent_with_a_new_skill(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $actor = $this->actor();

        $this->app->make(AgentFileInstaller::class)->install($actor, 0);

        $tokenHash = DriverRun::hashOf('token');

        $this->dispatch(new CreateDriverRunCommand($actor->actorId(), 'chat', $tokenHash, AppServerDriver::class));

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page->where('pendingAction', null));

        $this->skill('Deploy');

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingAction.label', self::publishLabelFor(trans_choice('core.publishing.review.agents', 1)))
            ->where('pendingAction.dialog.key', DialogReferenceData::to(PublicationReviewDialog::class)->key));

        $this->assertDialog('/skills', DialogReferenceData::to(
            PublicationReviewDialog::class,
        ), fn (AssertableInertia $dialog) => $dialog
            ->has('dialog.agents', 1)
            ->where('dialog.agents.0.actorId', $actor->actorId())
            ->where('dialog.agents.0.files.0.path', 'skills/deploy/SKILL.md')
            ->where('dialog.publish.confirm', null));

        File::deleteDirectory($root);
    }

    public function test_the_publish_label_counts_main_and_started_agents_together(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $main = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $inbox = $this->openInbox('Work', [$user, $main]);
        $requestDigest = hash('sha256', 'request');
        $inputDigest = hash('sha256', 'work');

        $this->dispatch(new AssignAgentCommand(
            $main->id,
            $child->id,
            $inbox->id,
            'Read the skill.',
            AssignmentReceiptData::new('task:publication-review', $requestDigest, $inputDigest),
        ));

        $installer = $this->app->make(AgentFileInstaller::class);

        foreach ([$main, $child] as $agent) {
            $installer->install($agent, 0);

            $tokenHash = DriverRun::hashOf($agent->id);

            $this->dispatch(
                new CreateDriverRunCommand($agent->actorId, $inbox->id, $tokenHash, AppServerDriver::class),
            );
        }

        $this->dispatch(new CreateSkillCommand(CreateSkillData::new('Deploy', 'Read before a release.', '# Deploy')));

        $expectedLabel = self::publishLabelFor(trans_choice('core.publishing.review.agents', 2));

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingAction.label', $expectedLabel));

        File::deleteDirectory($root);
    }

    /**
     * @param  string  $name
     * @return SkillResource
     */
    private function skill(string $name): SkillResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: $name, description: 'Read before answering messages.', body: '# Messages'),
            ),
        );
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('skills.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landingCards.0.line', __('skills.landing.way_line'))
            ->where(
                'frame.actions.primary.href',
                ReaderActionAddress::withoutRecord(DraftSkillCommand::class, ReaderActionAddress::QUIET),
            )
            ->where('frame.forms', []));
    }

    /**
     * The label of the button that publishes to them.
     */
    private static function publishLabelFor(string $who): string
    {
        return __('core.publishing.review.publish', ['who' => $who]);
    }
}
