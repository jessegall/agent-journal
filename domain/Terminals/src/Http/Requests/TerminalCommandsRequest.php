<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\LeftCommand;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use App\Http\Requests\HookRequest;
use Carbon\CarbonImmutable;
use Domain\Terminals\Data\CopyStateData;
use Domain\Terminals\Dto\ComposeProject;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

#[Scoped]
final class TerminalCommandsRequest extends HookRequest
{
    /**
     * A name Docker takes for a container.
     */
    private const string CONTAINER_NAME = '/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,127}$/';

    /**
     * The branch the journal gives the copy of an agent.
     */
    private const string COPY_BRANCH = '/^journal\/[a-z0-9-]{1,90}$/';

    /**
     * The folder of a copy a user started a chat in, named by the time, with that of its project.
     */
    private const string DATED_COPY = '/^\d{8}-\d{6}\/[^\/\x00-\x1f]{1,120}$/u';

    /**
     * The id of a commit.
     */
    private const string COMMIT = '/^[0-9a-f]{40,64}$/';

    /**
     * The most names of files or subjects of commits that are kept of one copy.
     */
    private const int NAME_LIMIT = 20;

    /**
     * The most characters kept of such a name.
     */
    private const int NAME_LENGTH_LIMIT = 200;

    /**
     * The commands of which something runs on the machine.
     *
     * @return list<string>
     */
    public function runningIds(): array
    {
        return $this->idsUnder('running');
    }

    /**
     * The commands that were over and of which the machine ended what still ran.
     *
     * @return list<string>
     */
    public function sweptIds(): array
    {
        return $this->idsUnder('swept');
    }

    /**
     * The start of the journal the machine reports after, in seconds; none in every other request.
     *
     * @return Option<int>
     */
    public function reportedStart(): Option
    {
        return Option::fromValue($this->integer('restarted'))->filter(static fn (int $at): bool => $at > 0);
    }

    /**
     * The runs with a folder of their chat on the machine that reports after a start of the journal.
     *
     * @return list<string>
     */
    public function folderRunIds(): array
    {
        return $this->idsUnder('folders');
    }

    /**
     * The commands and processes of which something runs on the machine that reports after a start of the journal.
     *
     * @return list<string>
     */
    public function aliveIds(): array
    {
        return $this->idsUnder('alive');
    }

    /**
     * The runs of agents with a container on the machine.
     *
     * @return list<string>
     */
    public function runIds(): array
    {
        return $this->idsUnder('runs');
    }

    /**
     * The runs with a folder of their chat on the machine.
     *
     * @return list<string>
     */
    public function chatRunIds(): array
    {
        return $this->idsUnder('chats');
    }

    /**
     * The branches of the agents with a copy of a project on the machine.
     *
     * @return list<string>
     */
    public function copyBranches(): array
    {
        $branches = array_filter($this->wordsUnder('copies'), self::isCopyBranch(...));

        return array_values($branches);
    }

    /**
     * The branch of the copy the machine looked at; none when it did not.
     *
     * @return Option<string>
     */
    public function readBranch(): Option
    {
        return $this->copyBranchUnder('copy');
    }

    /**
     * What the copy the machine looked at holds; none when it does not say on which commit it stands.
     *
     * @return Option<CopyStateData>
     */
    public function copyState(): Option
    {
        return Option::fromValue($this->string('head')->value())
            ->filter(static fn (string $head): bool => preg_match(self::COMMIT, $head) === 1)
            ->map(fn (string $head): CopyStateData => CopyStateData::from([
                'head' => $head,
                'files' => $this->namesUnder('files'),
                'fileCount' => $this->integer('fileCount'),
                'commits' => $this->namesUnder('commits'),
                'commitCount' => $this->integer('commitCount'),
            ]));
    }

    /**
     * How many bytes the copy the machine looked at takes; none when it does not say it.
     *
     * @return Option<int>
     */
    public function copyBytes(): Option
    {
        return Option::fromValue($this->integer('bytes'))->filter(static fn (int $bytes): bool => $bytes > 0);
    }

    /**
     * How many bytes the temporary files of agents on the machine take; none when it did not measure them.
     *
     * @return Option<int>
     */
    public function temporaryBytes(): Option
    {
        return Option::when($this->has('temporaryKilobytes'), max(0, $this->integer('temporaryKilobytes')) * 1024);
    }

    /**
     * How many bytes the folders of the chats of a project on the machine take; none when it did not measure them.
     *
     * @return Option<int>
     */
    public function chatFolderBytes(): Option
    {
        return Option::when($this->has('chatProject'), max(0, $this->integer('chatKilobytes')) * 1024);
    }

    /**
     * The machine caches measured in this round.
     *
     * @return list<StorageShare>
     */
    public function cacheShares(): array
    {
        $shares = [];
        $measuredAt = CarbonImmutable::now();

        $kinds = [
            'cleanCopies' => StorageKind::CleanCopies,
            'previousVersions' => StorageKind::PreviousVersions,
        ];

        foreach ($kinds as $field => $kind) {
            if (! $this->has($field.'Kilobytes')) {
                continue;
            }

            $bytes = $this->cacheBytes($field.'Kilobytes');
            $clearableBytes = min($bytes, $this->cacheBytes($field.'ClearableKilobytes'));

            $shares[] = new StorageShare($kind, $bytes, $measuredAt, clearableBytes: $clearableBytes, isOnServer: false);
        }

        return $shares;
    }

    /**
     * The bytes reported under a cache measurement field.
     */
    private function cacheBytes(string $field): int
    {
        $kilobytes = $this->integer($field);
        $maximum = intdiv(PHP_INT_MAX, 1024);

        return min($maximum, max(0, $kilobytes)) * 1024;
    }

    /**
     * The space of the disk the chats lie on; none when the machine did not measure it.
     *
     * @return Option<DiskSpace>
     */
    public function diskSpace(): Option
    {
        $total = $this->integer('diskTotalKilobytes');

        return Option::when(
            $total > 0,
            fn (): DiskSpace => new DiskSpace($total * 1024, max(0, $this->integer('diskFreeKilobytes')) * 1024),
        );
    }

    /**
     * The folder of the project whose chats were measured.
     */
    public function measuredProject(): string
    {
        return $this->string('chatProject')->toString();
    }

    /**
     * Whether the machine was to remove the copy, and kept it for what it holds now.
     */
    public function hasKeptCopy(): bool
    {
        return $this->boolean('kept');
    }

    /**
     * The branch of the copy the machine removed; none when it removed none.
     *
     * @return Option<string>
     */
    public function removedBranch(): Option
    {
        return $this->copyBranchUnder('removedCopy');
    }

    /**
     * The copy a user started a chat in that the machine removed, by its folder; none when it removed none.
     *
     * @return Option<string>
     */
    public function removedFolder(): Option
    {
        return Option::fromValue($this->string('removedFolder')->value())
            ->filter(static fn (string $folder): bool => preg_match(self::DATED_COPY, $folder) === 1);
    }

    /**
     * The file on the machine with the loose files of the copy it removed; none when there were none.
     *
     * @return Option<string>
     */
    public function keptChangesFile(): Option
    {
        return Option::fromValue($this->string('changes')->substr(0, self::NAME_LENGTH_LIMIT * 2)->value());
    }

    /**
     * The run of the agent whose containers the machine stopped or removed; none when it did neither.
     *
     * @return Option<string>
     */
    public function clearedRunId(): Option
    {
        return Option::fromValue($this->idsUnder('run')[0] ?? null);
    }

    /**
     * The names of the containers the machine stopped.
     *
     * @return list<string>
     */
    public function stoppedContainers(): array
    {
        return $this->containersUnder('stopped');
    }

    /**
     * The names of the containers the machine removed.
     *
     * @return list<string>
     */
    public function removedContainers(): array
    {
        return $this->containersUnder('removed');
    }

    /**
     * The run of the agent in whose container the machine ended a command nothing used; none when it ended none.
     *
     * @return Option<string>
     */
    public function sweptRunId(): Option
    {
        return Option::fromValue($this->idsUnder('sweptRun')[0] ?? null);
    }

    /**
     * The command the machine ended there.
     *
     * @return Option<LeftCommand>
     */
    public function leftCommand(): Option
    {
        return LeftCommand::fromText($this->string('left')->value());
    }

    /**
     * The projects of Docker Compose that run on the machine from copies of agents.
     *
     * @return list<ComposeProject>
     */
    public function composeProjects(): array
    {
        $projects = [];

        foreach ($this->wordsUnder('projects') as $word) {
            $projects = [...$projects, ...ComposeProject::fromText($word)];
        }

        return $projects;
    }

    /**
     * The ids under the name; anything else is left out.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function idsUnder(string $name): array
    {
        return array_values(array_filter($this->wordsUnder($name), Str::isUlid(...)));
    }

    /**
     * The names of containers under the name; anything Docker takes for no name is left out.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function containersUnder(string $name): array
    {
        return array_values(array_filter(
            $this->wordsUnder($name),
            static fn (string $word): bool => preg_match(self::CONTAINER_NAME, $word) === 1,
        ));
    }

    /**
     * The branch of a copy under the name; none for anything else.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private function copyBranchUnder(string $name): Option
    {
        return Option::fromValue($this->string($name)->value())->filter(self::isCopyBranch(...));
    }

    /**
     * The first names of the list under the name, each cut to a length that can be shown.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function namesUnder(string $name): array
    {
        $names = array_filter($this->array($name), is_string(...));

        return array_map(
            Str::limit(?, self::NAME_LENGTH_LIMIT),
            array_slice(array_values($names), 0, self::NAME_LIMIT),
        );
    }

    /**
     * Whether the word can be the branch of a copy.
     */
    private static function isCopyBranch(string $word): bool
    {
        return preg_match(self::COPY_BRANCH, $word) === 1;
    }

    /**
     * The words under the name, which stand there with a comma between them, each once.
     *
     * @param  string  $name
     * @return array<int, string>
     */
    private function wordsUnder(string $name): array
    {
        return array_unique(explode(',', $this->string($name)->value()));
    }
}
