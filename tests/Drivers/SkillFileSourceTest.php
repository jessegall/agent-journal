<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Publishing\SkillFileSource;
use Domain\Skills\SkillsApi;
use Symfony\Component\Yaml\Yaml;

#[Tests(SkillFileSource::class)]
final class SkillFileSourceTest extends EngineTestCase
{
    use SeedsStorage;

    private const string BODY = '# Review';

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

    /**
     * The files the source gives the actor, keyed by their path in the program's home folder.
     *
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
    private function skill(string $name): void
    {
        $this->domain(SkillsApi::class)->create(CreateSkillData::from([
            'name' => $name,
            'description' => 'Read before reviewing code.',
            'body' => self::BODY,
        ]));
    }

    /**
     * A new Claude agent, acting, with a ready checkout of a project's own folder.
     */
    private function agentWithCheckout(): Actor
    {
        $accountId = $this->accountId();
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agent, $accountId, CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $project = $this->readyProject();

        $this->current()->actAs($agent);

        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);
        $confirmData = ConfirmProjectCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->dispatch(new ConfirmProjectCheckoutCommand($project->id, $checkout->id, $checkout->operation_id, $checkout->generation, $confirmData));

        return $agent;
    }
}
