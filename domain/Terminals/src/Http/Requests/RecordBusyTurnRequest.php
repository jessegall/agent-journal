<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A launcher reporting that the provider did not answer the turn of its authenticated run, which goes on with another
 * model.
 */
#[Scoped]
final class RecordBusyTurnRequest extends FormRequest
{
    /**
     * The rules: both are models of the provider of the run.
     *
     * @param  AccountProviderRegistry  $providers
     * @return array<string, list<mixed>>
     */
    public function rules(AccountProviderRegistry $providers): array
    {
        $models = $providers->ofDriver($this->run()->driver)->models()->keys();

        return [
            'model' => ['required', 'string', Rule::in($models)],
            'next' => ['required', 'string', Rule::in($models)],
        ];
    }

    /**
     * The run authenticated by the terminal route's middleware.
     */
    public function run(): DriverRunContract
    {
        return ActAsDriverRun::runOf($this);
    }

    /**
     * The model that did not answer.
     */
    public function busyModel(): string
    {
        return $this->string('model')->toString();
    }

    /**
     * The model the turn goes on with.
     */
    public function nextModel(): string
    {
        return $this->string('next')->toString();
    }
}
