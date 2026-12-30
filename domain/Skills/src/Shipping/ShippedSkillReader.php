<?php

declare(strict_types=1);

namespace Domain\Skills\Shipping;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainFolder;
use App\Engine\Options\Option;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\SkillFileSource;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads the skills the journal and its domains ship: resources/skills/<key>/SKILL.md, with the name, the description
 * and whether every agent must read it above the text.
 */
#[Scoped]
final readonly class ShippedSkillReader
{
    /**
     * The folder of a domain that holds its skills.
     */
    private const string DOMAIN_FOLDER = 'resources/skills';

    /**
     * The folder of the journal's own skills among its resources.
     */
    private const string JOURNAL_FOLDER = 'skills';

    public function __construct(private Journal $journal, private Filesystem $files) {}

    /**
     * Every shipped skill: the journal's own, then those of the domains in their order.
     *
     * @return list<ShippedSkillData>
     */
    public function all(): array
    {
        $folders = array_map(self::folderOf(...), $this->journal->domains()->make());

        $skills = array_map($this->skillsIn(...), [resource_path(self::JOURNAL_FOLDER), ...$folders]);

        return array_merge(...$skills);
    }

    /**
     * The skill as this version ships it; none when it ships it no longer.
     *
     * @param  Skill  $skill
     * @return Option<ShippedSkillData>
     */
    public function of(Skill $skill): Option
    {
        return Option::fromValue(array_find($this->all(), self::isShippedAs(?, $skill)));
    }

    /**
     * The folder of the skills the domain ships.
     */
    private static function folderOf(Domain $domain): string
    {
        return DomainFolder::pathOf($domain).'/'.self::DOMAIN_FOLDER;
    }

    /**
     * The skills in the folder.
     *
     * @param  string  $folder
     * @return list<ShippedSkillData>
     */
    private function skillsIn(string $folder): array
    {
        $paths = array_values($this->files->glob("{$folder}/*/".SkillFileSource::FILE_NAME));

        return array_map($this->skillIn(...), $paths);
    }

    /**
     * The skill the file holds, under the name of its folder.
     */
    private function skillIn(string $path): ShippedSkillData
    {
        $text = $this->files->get($path);
        $facts = Yaml::parse(SkillFileSource::frontMatterIn($text));

        return ShippedSkillData::new(basename(dirname($path)), CreateSkillData::new(
            $facts['name'],
            $facts['description'],
            SkillFileSource::bodyIn($text),
            $facts['required'],
        ));
    }

    /**
     * Whether the shipped skill is the one the skill was made from.
     */
    private static function isShippedAs(ShippedSkillData $shipped, Skill $skill): bool
    {
        return $shipped->key === $skill->shipped_key;
    }
}
