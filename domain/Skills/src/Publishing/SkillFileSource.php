<?php

declare(strict_types=1);

namespace Domain\Skills\Publishing;

use App\Engine\Actors\ActorProgramReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Publishing\AgentEditReader;
use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Dtos\AgentFile;
use App\Engine\Publishing\Dtos\PublicationPath;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\PublishedFileReader;
use Domain\Skills\Models\Skill;
use Domain\Skills\Support\SkillFolderName;
use Generator;
use Illuminate\Support\Collection;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Symfony\Component\Yaml\Yaml;

/**
 * Gives an agent each journal skill as skills/<folder name>/SKILL.md, leaving out a skill its project has of the same
 * name.
 */
final readonly class SkillFileSource implements AgentFileSource
{
    private const string FILE_NAME = 'SKILL.md';

    private const string FOLDER = 'skills';

    private const string FRONT_MATTER_MARK = "---\n";

    public function __construct(
        private ActorProgramReader $programs,
        private CheckoutFileReader $files,
        private PublishedFileReader $published,
        private AgentEditReader $agentEdits,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): iterable
    {
        $projectSkills = $this->projectSkillsOf($request->actor);
        $skills = Skill::query()->oldestNumberFirst()->get();

        if ($request->isAutomatic()) {
            yield from $this->removedByAgents($request->actor, $skills);
        }

        foreach ($skills as $skill) {
            if (in_array($skill->folder_name, $projectSkills, true)) {
                continue;
            }

            foreach ($this->textGivenTo($request, $skill) as $text) {
                yield AgentFile::of(self::pathOf($skill), $text, PublicationMode::Automatically);
            }
        }
    }

    /**
     * Where the skill's SKILL.md lies in the program's home folder.
     */
    public static function pathOf(Skill $skill): PublicationPath
    {
        return PublicationPath::of(PublicationRoot::ProgramHome, self::FOLDER."/{$skill->folder_name}/".self::FILE_NAME);
    }

    /**
     * The body of a SKILL.md this source wrote: the text below its front matter.
     */
    public static function bodyIn(string $text): string
    {
        $sections = explode(self::FRONT_MATTER_MARK, $text, 3);
        $below = $sections[2] ?? $text;

        return substr($below, 1);
    }

    /**
     * The skill's text the agent gets: as it is now, or, when the version publishes by itself and an agent wrote the
     * skill last, the text the agent has in use, and none for a skill an agent added.
     *
     * @param  PublicationRequest  $request
     * @param  Skill  $skill
     * @return Option<string>
     */
    private function textGivenTo(PublicationRequest $request, Skill $skill): Option
    {
        $isAgentEdit = $request->isAutomatic() && $this->agentEdits->isAgentEdit($skill->text_actor_id);

        if ($isAgentEdit) {
            return $this->published->read($request->actor->getKey(), self::pathOf($skill));
        }

        return new Some(self::textOf($skill));
    }

    /**
     * The skills an agent deleted, as the agent of the files still has them in use.
     *
     * @param  Actor  $actor
     * @param  Collection<int, Skill>  $skills
     * @return Generator<int, AgentFile>
     */
    private function removedByAgents(Actor $actor, Collection $skills): Generator
    {
        $currentPaths = $skills->map(static fn (Skill $skill): string => self::pathOf($skill)->relative)->all();

        $removedKeys = array_filter($this->agentEdits->removedKeys(), self::isSkillPath(...));

        foreach (array_diff($removedKeys, $currentPaths) as $path) {
            $destination = PublicationPath::of(PublicationRoot::ProgramHome, $path);

            foreach ($this->published->read($actor->getKey(), $destination) as $text) {
                yield AgentFile::of($destination, $text, PublicationMode::Automatically);
            }
        }
    }

    /**
     * Whether a removed text was a skill's file.
     */
    private static function isSkillPath(string $key): bool
    {
        return str_starts_with($key, self::FOLDER.'/');
    }

    /**
     * The folder names of the skills in the actor's project, in the folders its program reads them from.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function projectSkillsOf(Actor $actor): array
    {
        foreach ($this->programs->providerOf($actor) as $provider) {
            $paths = $this->files->list($actor, $provider->skillFolders(), self::FILE_NAME);

            return array_map(self::folderNameOf(...), $paths);
        }

        return [];
    }

    /**
     * The folder name of the skill whose SKILL.md lies at the path.
     */
    private static function folderNameOf(string $path): string
    {
        return SkillFolderName::of(basename(dirname($path)));
    }

    /**
     * The skill's SKILL.md: its name and description as YAML front matter, then its body as it is.
     */
    private static function textOf(Skill $skill): string
    {
        $frontMatter = Yaml::dump(['name' => $skill->folder_name, 'description' => $skill->description]);

        return self::FRONT_MATTER_MARK.$frontMatter.self::FRONT_MATTER_MARK."\n{$skill->body}";
    }
}
