<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One hook call a run's program made, numbered in the order the run received them.
 *
 * @property string $id
 * @property string $driver_run_id
 * @property int $number
 * @property string $event
 * @property array<string, mixed> $payload
 */
#[Table('driver_run_hook_calls')]
final class DriverRunHookCall extends ChildModel
{
    protected function casts(): array
    {
        return [
            'payload' => 'array',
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
        $hookCall->save();

        return $hookCall;
    }

    // ----------[ Getters ]----------

    public function asResource(): DriverRunHookCallResource
    {
        return DriverRunHookCallResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<DriverRun, $this>
     */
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
}
