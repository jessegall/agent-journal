<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\ShellCall;
use App\Engine\Shell\Enums\ProcessState;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One shell command an agent ran in a driver run: its command line, what it printed and whether it still runs.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $run_id
 * @property string $tool_call_id
 * @property string $command
 * @property Option<string> $output
 * @property ProcessState $state
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 * @method static \App\Engine\Domains\ModelQuery<static> withToolCall(string $runId, string $toolCallId)
 *
 * @mixin \Eloquent
 */
#[Table('processes')]
final class Process extends RootModel
{
    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => ProcessState::Running->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => ProcessState::class,
            'output' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the process running the command.
     */
    public static function create(Actor $actor, string $runId, ShellCall $call): self
    {
        $process = new self();
        $process->actor_id = $actor->getKey();
        $process->run_id = $runId;
        $process->tool_call_id = $call->toolCallId;
        $process->command = $call->command;
        $process->save();
        $process->raise(new ProcessCreated($process->id, $process->actor_id));

        return $process;
    }

    // ----------[ Mutations ]----------

    /**
     * Finishes the process with its output.
     */
    public function finish(ShellCall $call): void
    {
        $this->assertRunning();
        $this->output = new Some($call->output);
        $this->state = ProcessState::Finished;
        $this->save();
        $this->raise(new ProcessFinished($this->id, $this->actor_id));
    }

    // ----------[ Getters ]----------

    public function asResource(): ProcessResource
    {
        return ProcessResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a process that has finished already.
     */
    private function assertRunning(): void
    {
        if ($this->state === ProcessState::Finished) {
            throw ProcessRefused::finished($this->id);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the processes to those of the tool call in the run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withToolCall(Builder $query, string $runId, string $toolCallId): void
    {
        $query->where('run_id', $runId)->where('tool_call_id', $toolCallId);
    }
}
