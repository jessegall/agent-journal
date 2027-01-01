<?php

declare(strict_types=1);

namespace Domain\Skills\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\RefusedKeyReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\AgentEditReader;
use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Contracts\PublishedFileReader;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\EditedText;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Skills\Dto\OfferedSkillFile;
use Domain\Skills\Journal\JournalSkill;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Generator;
use Override;
use Symfony\Component\Yaml\Yaml;

/**
 * Gives an agent each journal skill as skills/<folder name>/SKILL.md, leaving out a skill its project has of the same
 * name, and the one on the journal for an agent that has its text already.
 */
final readonly class SkillFileSource implements AgentFileSource
{
    /**
     * The file that holds a skill's text.
     */
    public const string FILE_NAME = 'SKILL.md';

    private const string FOLDER = 'skills';

    private const string FRONT_MATTER_MARK = "---\n";

    public function __construct(
        private ProjectSkillReader $projectSkills,
        private PublishedFileReader $published,
        private AgentEditReader $agentEdits,
        private JournalSkill $journal,
        private RefusedKeyReader $refusedKeys,
        private CurrentWalk $walk,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): Generator
    {
        $projectSkills = $this->projectSkills->pathsOf($request->actor);
        $current = $this->currentTextsOf($request->actor, $projectSkills);
        $texts = $this->textsGivenTo($request, $current);

        foreach ($texts as $relative => $text) {
            $path = PublicationPath::of(PublicationRoot::DriverHome, $relative);

            yield AgentFile::of($path, $text);
        }
    }

    /**
     * Where the skill's SKILL.md lies in the driver's home folder.
     */
    public static function pathOf(SkillResource $skill): PublicationPath
    {
        return self::pathForFolder($skill->folderName);
    }

    /**
     * Where the SKILL.md of a skill in the folder lies in the driver's home folder.
     */
    public static function pathForFolder(string $folder): PublicationPath
    {
        return PublicationPath::of(PublicationRoot::DriverHome, self::FOLDER."/{$folder}/".self::FILE_NAME);
    }

    /**
     * What stands in the front matter of a SKILL.md, as YAML.
     */
    public static function frontMatterIn(string $text): string
    {
        return explode(self::FRONT_MATTER_MARK, $text, 3)[1];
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
     * The journal's skills as they are now, by their path, without those the actor has from elsewhere.
     *
     * @param  Actor  $actor
     * @param  array<string, string>  $projectSkills
     * @return array<string, EditedText>
     */
    private function currentTextsOf(Actor $actor, array $projectSkills): array
    {
        $knownKeys = $this->journal->isRequiredOf($actor) ? [] : [JournalSkill::KEY];
        $leftOutKeys = [...$knownKeys, ...$this->refusedKeys->refusedKeysFor($actor)];
        $current = [];

        // The same for every agent, so a walk over many of them reads and writes them once.
        foreach ($this->walk->remember('offered-skill-files', self::offeredFiles(...)) as $file) {
            $isLeftOut = $file->shippedKey->filter(in_array(?, $leftOutKeys, true));

            if (array_key_exists($file->folder, $projectSkills) || $isLeftOut->isDefined()) {
                continue;
            }

            $current[$file->path] = $file->text;
        }

        return $current;
    }

    /**
     * The file of every skill the journal offers.
     *
     * @return list<OfferedSkillFile>
     */
    private static function offeredFiles(): array
    {
        $files = [];

        foreach (Skill::offeredQuery()->readable()->oldestNumberFirst()->inParts() as $skill) {
            $published = $skill->asResource();
            $text = new EditedText(self::textOf($published), $published->textActorId);

            $files[] = new OfferedSkillFile(
                $skill->folder_name,
                Option::fromValue($skill->shipped_key),
                self::pathOf($published)->relative,
                $text,
            );
        }

        return $files;
    }

    /**
     * The skills' texts the agent gets by path: as they are now, or, when the version publishes by itself, as the agent
     * has them in use where an agent wrote or deleted a skill last.
     *
     * @param  PublicationRequest  $request
     * @param  array<string, EditedText>  $current
     * @return array<string, string>
     */
    private function textsGivenTo(PublicationRequest $request, array $current): array
    {
        if (! $request->isAutomatic()) {
            return array_map(static fn (EditedText $edited): string => $edited->text, $current);
        }

        $actorId = $request->actor->actorId();

        return $this->agentEdits->textsGiven($current, $this->publishedSkill($actorId, ?));
    }

    /**
     * The text the agent has in use at a skill's path; none for a key that is no skill's.
     *
     * @param  string  $actorId
     * @param  string  $key
     * @return Option<string>
     */
    private function publishedSkill(string $actorId, string $key): Option
    {
        if (! self::isSkillPath($key)) {
            return None::create();
        }

        return $this->published->read($actorId, PublicationPath::of(PublicationRoot::DriverHome, $key));
    }

    /**
     * Whether a removed text was a skill's file.
     */
    private static function isSkillPath(string $key): bool
    {
        return str_starts_with($key, self::FOLDER.'/');
    }

    /**
     * The skill's SKILL.md: its name and description as YAML front matter, then its body as it is.
     */
    private static function textOf(SkillResource $skill): string
    {
        $frontMatter = Yaml::dump([
            'name' => $skill->folderName,
            'description' => $skill->description,
        ]);

        return self::FRONT_MATTER_MARK.$frontMatter.self::FRONT_MATTER_MARK."\n{$skill->body}";
    }
}
