<?php

declare(strict_types=1);

namespace Domain\Skills\Publishing;

use App\Engine\Actors\ActorProgramReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Dtos\AgentFile;
use App\Engine\Publishing\Dtos\PublicationPath;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use Domain\Skills\Models\Skill;
use Domain\Skills\Support\SkillFolderName;
use Override;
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
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): iterable
    {
        $projectSkills = $this->projectSkillsOf($request->actor);

        foreach (Skill::query()->oldestNumberFirst()->get() as $skill) {
            if (in_array($skill->folder_name, $projectSkills, true)) {
                continue;
            }

            yield AgentFile::of(self::pathOf($skill), self::textOf($skill), PublicationMode::Automatically);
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
