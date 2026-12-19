<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PublicationReviewData;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Http\Pages\SkillsIndexPage;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

#[PageTest(SkillsIndexPage::class)]
final class SkillsIndexPageTest extends EngineTestCase
{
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

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page->where('pendingAction', null));

        $this->skill('Deploy');

        $response = $this->get('/skills');

        File::deleteDirectory($root);

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('review')
            ->where('pendingAction.label', trans_choice('core.publishing.review.publish', 1, ['count' => 1]))
            ->where('pendingAction.dialog.key', DialogReferenceData::to(PublicationReviewData::class)->key)
            ->reloadOnly('review', fn (AssertableInertia $reload) => $reload
                ->has('review.agents', 1)
                ->where('review.agents.0.actorId', $actor->actorId())
                ->where('review.agents.0.files.0.path', 'skills/deploy/SKILL.md')
                ->has('review.publish')));
    }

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
            ->where('landing.ways.0.line', __('skills.landing.way_line'))
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(CreateSkillCommand::class)->key)
            ->where('frame.forms.0.url', ReaderActionAddress::withoutRecord(CreateSkillCommand::class)));
    }
}
