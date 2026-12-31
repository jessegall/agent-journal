<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\CommandTool;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Commands\RecordSkillReading\RecordSkillReadingCommand;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Exceptions\SkillRefused;
use Domain\Skills\Models\Skill;
use Domain\Skills\Support\SkillFolderName;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[WholeOutput]
#[AlwaysLoaded]
#[SafeWithOutsiders]
#[Name('skills_read')]
#[Policy(Skill::class, Authorize::Read)]
#[Description('skills.mcp.tools.read.description')]
final class ReadSkillTool extends CommandTool
{
    protected string $command = ReadSkillsCommand::class;

    public function __construct(
        private readonly CurrentRun $run,
        private readonly CommandBus $commands,
        private readonly DisplayDelivery $delivery,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->anyOf([$schema->string(), $schema->array()->items($schema->string())])
                ->description(__('skills.mcp.tools.read.skill.description'))
                ->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $given = array_values(array_filter($request->array('skill'), is_string(...)));

        return parent::commandFor(new Request(['skills' => $this->idsOf($given)]));
    }

    /**
     * The id of each skill that is given by its id, its name or its folder; refused for a name no skill has.
     *
     * @param  list<string>  $given
     * @return list<string>
     */
    private function idsOf(array $given): array
    {
        $names = array_values(array_filter($given, self::isName(...)));
        $idsByFolder = $this->idsByFolder($names);
        $ids = [];

        foreach ($given as $one) {
            $ids[] = self::isName($one) ? self::idNamed($one, $idsByFolder) : $one;
        }

        return $ids;
    }

    /**
     * The ids of the skills the names may stand for, by their folder, read at once.
     *
     * @param  list<string>  $names
     * @return array<string, string>
     */
    private function idsByFolder(array $names): array
    {
        if ($names === []) {
            return [];
        }

        $folders = array_merge(...array_map(self::foldersOf(...), $names));

        return Skill::offeredQuery()->inFolders($folders)->pluck('id', 'folder_name')->all();
    }

    /**
     * The id of the skill of that name, one somebody wrote before a shipped one; refused when there is none.
     *
     * @param  string  $name
     * @param  array<string, string>  $idsByFolder
     * @return string
     */
    private static function idNamed(string $name, array $idsByFolder): string
    {
        foreach (self::foldersOf($name) as $folder) {
            if (array_key_exists($folder, $idsByFolder)) {
                return $idsByFolder[$folder];
            }
        }

        throw SkillRefused::unknownName($name);
    }

    /**
     * The folders a skill of that name can have: its own, and that of a skill the journal ships.
     *
     * @param  string  $name
     * @return list<string>
     */
    private static function foldersOf(string $name): array
    {
        $folder = SkillFolderName::of($name);

        return [$folder, SkillFolderName::of(Skill::SHIPPED_PREFIX.$name)];
    }

    /**
     * Whether the text is a name, and neither an id nor a number.
     */
    private static function isName(string $given): bool
    {
        $id = Str::chopStart($given, 'skill:');

        return ! Str::isUlid($id) && ! ctype_digit($id);
    }

    /**
     * Each skill with the body of the version the agent has in use, recorded as read for the chat of its run; one that
     * was asked for alone by itself.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert(is_array($result));

        foreach ($result as $reading) {
            $this->offerReading($reading);
        }

        if (count($result) === 1) {
            return $result[0];
        }

        return $result;
    }

    /**
     * Records the committed reading for the run behind the request; a failure to show it never undoes the read.
     */
    private function offerReading(SkillReadingData $reading): void
    {
        foreach ($this->run->origin() as $origin) {
            $command = new RecordSkillReadingCommand($origin, (string) Str::ulid(), $reading);

            $this->delivery->attempt(RecordSkillReadingCommand::class, fn () => $this->commands->dispatch($command));
        }
    }
}
