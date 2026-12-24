<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use App\Engine\Shell\Dto\LeftCommand;
use App\Http\Requests\HookRequest;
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
     * The runs of agents with a container on the machine.
     *
     * @return list<string>
     */
    public function runIds(): array
    {
        return $this->idsUnder('runs');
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
