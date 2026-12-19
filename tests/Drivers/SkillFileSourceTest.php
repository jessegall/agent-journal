<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\PublishedFileReader;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Publishing\SkillFileSource;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsApi;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\Yaml\Yaml;

#[Tests(SkillFileSource::class)]
final class SkillFileSourceTest extends EngineTestCase
{
    use EndsStorageWork;
    use SeedsStorage;

    /**
     * The body.
     */
    private const string BODY = '# Review';

    /**
     * The front matter mark.
     */
    private const string FRONT_MATTER_MARK = "---\n";

    public function test_each_skill_is_a_skill_file_with_its_name_and_description_above_its_body(): void
    {
        $actor = $this->actor();

        $this->skill('Code Review');

        $files = $this->filesFor($actor);

        $this->assertSame(['skills/code-review/SKILL.md'], array_keys($files));

        $frontMatter = Yaml::dump([
            'name' => 'code-review',
            'description' => 'Read before reviewing code.',
        ]);

        $fileSections = explode(self::FRONT_MATTER_MARK, $files['skills/code-review/SKILL.md']);
        $bodyBelowMark = PHP_EOL.self::BODY;

        $this->assertSame(['', $frontMatter, $bodyBelowMark], $fileSections);
    }

    public function test_a_skill_the_project_has_of_the_same_name_is_left_out(): void
    {
        $agent = $this->agentWithCheckout();

        $this->skill('Code Review');
        $this->skill('Deploy');

        $this->agentsDocker()->output = "file\n.claude/skills/Code Review/SKILL.md\n";

        $this->assertSame(['skills/deploy/SKILL.md'], array_keys($this->filesFor($agent)));
    }

    public function test_the_preview_names_the_skill_the_project_replaces_with_its_path(): void
    {
        $agent = $this->agentWithCheckout();

        $replaced = $this->skill('Code Review');

        $this->skill('Deploy');

        $this->agentsDocker()->output = "file\n.claude/skills/Code Review/SKILL.md\n";

        $note = __('skills.instructions.replaced', [
            'number' => $replaced->number,
            'name' => $replaced->name,
            'path' => '.claude/skills/Code Review/SKILL.md',
        ]);

        $this->get("/instructions?agent={$agent->actorId()}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('preview', fn (AssertableInertia $reload) => $reload->where('preview.notes', [$note])));
    }

    public function test_an_agent_edit_waits_for_review_when_changes_publish_by_themselves(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $this->actor();

        $skills = $this->domain(SkillsApi::class);

        $edited = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Deploy', description: 'Read before deploying.', body: 'deploy-v1'),
            ),
        );

        $corrected = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Review', description: 'Read before reviewing.', body: 'review-v1'),
            ),
        );

        $agent = $this->agentOnClaude();
        $installer = $this->app->make(AgentFileInstaller::class);

        $installer->install($agent, 0);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(new UpdateSkillCommand($edited->id, UpdateSkillData::new(body: 'deploy-v2'))),
        );

        $this->dispatch(new UpdateSkillCommand($corrected->id, UpdateSkillData::new(body: 'review-v2')));

        $installer->install($agent, 0, PublicationMode::Automatically);

        $published = $this->app->make(PublishedFileReader::class);

        $deployByItself = $this->bodyOf(
            $published->read(
                $agent->actorId(),
                PublicationPath::of(PublicationRoot::ProgramHome, 'skills/deploy/SKILL.md'),
            ),
        );

        $reviewByItself = $this->bodyOf(
            $published->read(
                $agent->actorId(),
                PublicationPath::of(PublicationRoot::ProgramHome, 'skills/review/SKILL.md'),
            ),
        );

        $installer->install($agent, 0);

        $deployByHand = $this->bodyOf(
            $published->read(
                $agent->actorId(),
                PublicationPath::of(PublicationRoot::ProgramHome, 'skills/deploy/SKILL.md'),
            ),
        );

        File::deleteDirectory($root);

        $this->assertSame('deploy-v1', $deployByItself);
        $this->assertSame('review-v2', $reviewByItself);
        $this->assertSame('deploy-v2', $deployByHand);
    }

    public function test_a_skill_an_agent_deleted_stays_until_a_user_reviewed_it(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $this->actor();

        $skills = $this->domain(SkillsApi::class);

        $byAgent = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Deploy', description: 'Read before deploying.', body: 'deploy-v1'),
            ),
        );

        $byUser = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Review', description: 'Read before reviewing.', body: 'review-v1'),
            ),
        );

        $agent = $this->agentOnClaude();
        $installer = $this->app->make(AgentFileInstaller::class);

        $installer->install($agent, 0);

        $this->asActor($agent, fn () => $this->dispatch(new DeleteSkillCommand($byAgent->id)));

        $this->dispatch(new DeleteSkillCommand($byUser->id));

        $installer->install($agent, 0, PublicationMode::Automatically);

        $published = $this->app->make(PublishedFileReader::class);
        $deployPath = PublicationPath::of(PublicationRoot::ProgramHome, 'skills/deploy/SKILL.md');
        $reviewPath = PublicationPath::of(PublicationRoot::ProgramHome, 'skills/review/SKILL.md');
        $deployByItself = $this->bodyOf($published->read($agent->actorId(), $deployPath));
        $reviewByItself = $published->read($agent->actorId(), $reviewPath);

        $installer->install($agent, 0);

        $deployByHand = $published->read($agent->actorId(), $deployPath);

        $installer->install($agent, 0, PublicationMode::Automatically);

        $deployAfterReview = $published->read($agent->actorId(), $deployPath);

        File::deleteDirectory($root);

        $this->assertSame('deploy-v1', $deployByItself);
        $this->assertTrue($reviewByItself->isEmpty());
        $this->assertTrue($deployByHand->isEmpty());
        $this->assertTrue($deployAfterReview->isEmpty());
    }

    /**
     * The body of a published SKILL.md.
     *
     * @param  Option<string>  $text
     * @return string
     */
    private function bodyOf(Option $text = new None()): string
    {
        return SkillFileSource::bodyIn($text->get());
    }

    /**
     * A new agent on Claude.
     */
    private function agentOnClaude(): Actor
    {
        $accountId = $this->accountId();
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $agent->actorId(),
                $accountId,
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        return $agent;
    }

    /**
     * The files the source gives the actor, keyed by their path in the program's home folder.
     *
     * @param  Actor  $actor
     * @return array<string, string>
     */
    private function filesFor(Actor $actor): array
    {
        $files = [];

        foreach ($this->app->make(SkillFileSource::class)->filesFor(PublicationRequest::of($actor)) as $file) {
            $files[$file->destination()->relative] = $file->contents();
        }

        return $files;
    }

    /**
     * A new skill of that name.
     */
    private function skill(string $name): SkillResource
    {
        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: $name, description: 'Read before reviewing code.', body: self::BODY),
            ),
        );
    }

    /**
     * A new Claude agent, acting, with a ready checkout of a project's own folder.
     */
    private function agentWithCheckout(): Actor
    {
        $accountId = $this->accountId();
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $agent->actorId(),
                $accountId,
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $project = $this->readyProject();

        $this->current()->actAs($agent);

        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);

        $confirmData = PreparedCheckoutData::from([
            'commit' => str_repeat('a', 40),
            'branch' => 'main',
        ]);

        $this->confirmCheckout($checkout, $confirmData);

        return $agent;
    }
}
