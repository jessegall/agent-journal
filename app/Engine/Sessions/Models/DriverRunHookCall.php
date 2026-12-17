<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Dto\CreateDriverRunHookCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\States\Enums\HookType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One hook call a run's program made, numbered in the order the run received them.
 *
 * @property string $id
 * @property string $driver_run_id
 * @property int $number
 * @property string $event
 * @property array<array-key, mixed> $payload
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Option<string> $tool_name
 * @property ToolType $tool_type
 * @property Option<string> $detail
 * @property Option<string> $refusal
 * @property Option<string> $driver_call_id
 * @property HookDecision|null $decision
 * @property Option<string> $turn_id
 * @property Option<string> $native_subagent_key
 * @property-read DriverRun $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> after(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofJournalTool(string $toolName)
 * @method static \App\Engine\Domains\ModelQuery<static> ofToolTypes(list<\App\Engine\Drivers\Enums\ToolType> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> refusedStops()
 * @method static \App\Engine\Domains\ModelQuery<static> toolFinishesNewestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> toolRequestsAndFinishes()
 * @method static \App\Engine\Domains\ModelQuery<static> toolRequestsNewestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> turnBounds()
 * @method static \App\Engine\Domains\ModelQuery<static> unrefused()
 * @method static \App\Engine\Domains\ModelQuery<static> withDriverCall(string $toolName, string $driverCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> withDriverCallIds(list<string> $driverCallIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('driver_run_hook_calls')]
final class DriverRunHookCall extends ChildModel
{
    use MatchesNumber;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'tool_name' => OptionCast::class,
            'tool_type' => ToolType::class,
            'detail' => OptionCast::class,
            'refusal' => OptionCast::class,
            'turn_id' => OptionCast::class,
            'native_subagent_key' => OptionCast::class,
            'driver_call_id' => OptionCast::class,
            'decision' => HookDecision::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its run, as the run's call after the ones it has, under the id the journal gave the call when it has
     * one.
     */
    public static function create(DriverRun $run, CreateDriverRunHookCall $data): self
    {
        $hookCall = new self();

        $hookCall->fillFromData($data);

        $hookCall->driver_run_id = $run->id;
        $hookCall->number = NumberAllocator::nextAmong($run->hookCalls());

        $hookCall->save();

        return $hookCall;
    }

    // ----------[ Mutations ]----------

    /**
     * The shell command the call starts: one the agent requested to run and the states let through; none for any other.
     *
     * @param  HookCall  $call
     * @return Option<ShellCall>
     */
    public function startedShell(HookCall $call): Option
    {
        $isAllowedRequest = $this->isAllowedRequest();

        return $call->shellCall->filter(static fn (): bool => $isAllowedRequest);
    }

    /**
     * Writes why the journal refused the call.
     */
    public function refuse(string $reason): void
    {
        $this->refusal = Some::create($reason);

        $this->save();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the call requested a tool and the journal let it; false for a call saved before its decision was kept.
     */
    public function isAllowedRequest(): bool
    {
        $isRequest = HookType::ToolRequested->is(HookType::tryFrom($this->event));
        $isAllowed = Option::fromValue($this->decision)->filterNot(self::isRefusal(...))->isDefined();

        return $isRequest && $isAllowed;
    }

    /**
     * Whether the call is about the tool whose call the driver gave the id.
     */
    public function isForDriverCall(string $toolName, string $driverCallId): bool
    {
        $isOfTool = $this->tool_name->select($toolName)->isDefined();

        return $isOfTool && $this->driver_call_id->select($driverCallId)->isDefined();
    }

    /**
     * Whether the call reports that a tool finished.
     */
    public function isToolFinish(): bool
    {
        return HookType::ToolFinished->is(HookType::tryFrom($this->event));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DriverRunHookCallResource
    {
        return DriverRunHookCallResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<DriverRun, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class, 'driver_run_id');
    }

    // ----------[ Internals ]----------

    /**
     * Whether the decision keeps the program from going on as it requested.
     */
    private static function isRefusal(HookDecision $decision): bool
    {
        return $decision->isRefusal();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the calls numbered after the given number, in their order.
     *
     * @param  Builder<self>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function after(Builder $query, int $number): void
    {
        $query->where('number', '>', $number)->orderBy('number');
    }

    /**
     * Limits the query to the calls about a tool of one of the types.
     *
     * @param  Builder<self>  $query
     * @param  list<ToolType>  $types
     */
    #[Scope]
    protected function ofToolTypes(Builder $query, array $types): void
    {
        $query->whereIn('tool_type', $types);
    }

    /**
     * Limits the query to the prompts and the stops, which open and close a turn.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function turnBounds(Builder $query): void
    {
        $query->whereIn('event', [HookType::PromptSubmitted->value, HookType::StopRequested->value]);
    }

    /**
     * Limits the query to the calls whose stop the journal refused, in their order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function refusedStops(Builder $query): void
    {
        $query->where('event', HookType::StopRequested->value)->whereNotNull('refusal')->orderBy('number');
    }

    /**
     * Limits the query to the calls made as the program requested to use a tool, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toolRequestsNewestFirst(Builder $query): void
    {
        $query->where('event', HookType::ToolRequested->value)->orderByDesc('number');
    }

    /**
     * Limits the query to the calls made as the program requested to use a tool or as a tool finished.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toolRequestsAndFinishes(Builder $query): void
    {
        $query->whereIn('event', [HookType::ToolRequested->value, HookType::ToolFinished->value]);
    }

    /**
     * Limits the query to the calls about the tool whose call the driver gave the id.
     *
     * @param  Builder<self>  $query
     * @param  string  $toolName
     * @param  string  $driverCallId
     */
    #[Scope]
    protected function withDriverCall(Builder $query, string $toolName, string $driverCallId): void
    {
        $query->where('tool_name', $toolName)->where('driver_call_id', $driverCallId);
    }

    /**
     * Limits the query to the calls about a tool call the driver gave one of the ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $driverCallIds
     */
    #[Scope]
    protected function withDriverCallIds(Builder $query, array $driverCallIds): void
    {
        $query->whereIn('driver_call_id', $driverCallIds);
    }

    /**
     * Limits the query to the calls made as a tool finished, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toolFinishesNewestFirst(Builder $query): void
    {
        $query->where('event', HookType::ToolFinished->value)->orderByDesc('number');
    }

    /**
     * Limits the query to the calls of the journal tool, which a program names with its own prefix.
     *
     * @param  Builder<self>  $query
     * @param  string  $toolName
     */
    #[Scope]
    protected function ofJournalTool(Builder $query, string $toolName): void
    {
        $query->where(static fn (Builder $named): Builder => $named
            ->where('tool_name', $toolName)
            ->orWhere('tool_name', 'like', '%\\_\\_'.$toolName));
    }

    /**
     * Limits the query to the calls the journal did not refuse.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unrefused(Builder $query): void
    {
        $query->whereNull('refusal');
    }
}
