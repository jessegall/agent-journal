<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\ChooseNextStart\ChooseNextStartCommand;
use App\Agents\Dtos\ChosenAccount;
use App\Drivers\DriverKey;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
final class ChooseNextStartRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'driver' => ['required', 'string', 'max:64'],
            'accountId' => ['required', 'ulid'],
            'accountRevision' => ['required', 'integer', 'min:0'],
            'model' => ['required', 'string', 'max:128'],
        ];
    }

    public function command(): ChooseNextStartCommand
    {
        $agentId = (string) $this->route('agent');
        $driver = DriverKey::fromString($this->string('driver')->toString());
        $accountId = $this->string('accountId')->lower()->toString();
        $account = new ChosenAccount($accountId, $this->integer('accountRevision'));
        $model = $this->string('model')->toString();

        return new ChooseNextStartCommand($agentId, $driver, $account, $model);
    }
}
