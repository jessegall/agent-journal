<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Events\HookCallRefused;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\States\Enums\HookType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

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
 * @property-read DriverRun $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> after(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofToolTypes(list<\App\Engine\Drivers\Enums\ToolType> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> refusedStops()
 * @method static \App\Engine\Domains\ModelQuery<static> toolFinishesNewestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> toolRequestsNewestFirst()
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
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its run, as the run's call with the given number.
     */
    public static function create(DriverRun $run, int $number, HookCall $call): self
    {
        $hookCall = new self();

        $hookCall->driver_run_id = $run->id;
        $hookCall->number = $number;
        $hookCall->event = $call->event;
        $hookCall->payload = $call->payload;
        $hookCall->tool_name = Option::fromValue($call->toolName, '');
        $hookCall->tool_type = $call->toolType;
        $hookCall->detail = $call->toolSummary;

        $hookCall->save();

        return $hookCall;
    }

    // ----------[ Mutations ]----------

    /**
     * Records why the journal refused the call of the run, and raises the event for it.
     */
    public function refuse(DriverRun $run, string $reason): void
    {
        $this->refusal = Option::fromValue($reason);

        $this->save();

        $toolUseId = $run->toolUseOf($this->payload)->toolUseId;

        $this->raise(new HookCallRefused($run->id, $run->actor_id, $run->subject, $toolUseId, $reason));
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

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the calls numbered after the given number, in their order.
     *
     * @param  Builder<self>  $query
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
     * Limits the query to the calls made as the program asked to use a tool, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toolRequestsNewestFirst(Builder $query): void
    {
        $query->where('event', HookType::ToolRequested->value)->orderByDesc('number');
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
}
