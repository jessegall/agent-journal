<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Dtos\ToolLine;
use App\Agents\Events\RunningToolChanged;
use App\Agents\Resources\AgentRunningToolResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The tool call an agent's activity line names: the newest one its hooks let run, whether it still runs, and when that
 * last changed. One row per agent, which a new turn clears.
 *
 * @property string $id
 * @property string $agent_id
 * @property string|null $line
 * @property bool $is_running
 * @property CarbonImmutable $changed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Agent $agent
 * @property-read non-falsy-string $changed_at_text
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class AgentRunningTool extends JournalModel
{
    use Linkable;

    public const string CHANGED_AT_FORMAT = 'Y-m-d\TH:i:s.u\Z';

    protected $table = 'agent_running_tools';

    // Microseconds are kept, so two changes within one second still order.
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_running' => 'boolean',
            'changed_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(string $agentId, ToolLine $line): self
    {
        $tool = new self();
        $tool->agent_id = $agentId;
        $tool->start($line);

        return $tool;
    }

    // ----------[ Mutations ]----------

    /**
     * The agent's hooks let a tool call run: its line is the one shown, running from now.
     */
    public function start(ToolLine $line): void
    {
        $this->change($line->text, true);
    }

    /**
     * The agent's running call finished: its line stays, no longer running. With no line held nothing changes.
     */
    public function finish(): void
    {
        if ($this->hasNoRunningLine()) {
            return;
        }

        $this->change($this->line, false);
    }

    /**
     * A new turn of the agent began: no line is shown. A row already clear changes nothing.
     */
    public function clear(): void
    {
        if ($this->hasNoRecordedLine()) {
            return;
        }

        $this->change(null, false);
    }

    private function change(string|null $line, bool $isRunning): void
    {
        $this->line = $line;
        $this->is_running = $isRunning;
        $this->changed_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new RunningToolChanged($this->agent_id, $line, $isRunning, $this->changed_at_text));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentRunningToolResource
    {
        return AgentRunningToolResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * When the line last changed, in UTC with microseconds, as the browser orders the changes it receives.
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function changedAtText(): Attribute
    {
        return Accessor::get(fn () => $this->changed_at->setTimezone('UTC')->format(self::CHANGED_AT_FORMAT));
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * The agent the record belongs to.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }

    /** @phpstan-assert-if-false !=null $this->line */
    private function hasNoRunningLine(): bool
    {
        return ! $this->exists || $this->line === null || ! $this->is_running;
    }

    /** @phpstan-assert-if-false !=null $this->line */
    private function hasNoRecordedLine(): bool
    {
        return ! $this->exists || $this->line === null;
    }
}
