<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Terminal;

use App\Deprecated\Drivers\Contracts\TerminalDriver;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Http\Middleware\Terminal\AuthenticateHostMachineFolder;
use App\Deprecated\Projects\Models\HostMachineFolder;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A linked folder's launcher asks for a new terminal agent: which command, its name, the terminal's name, the
 * digest of the token it made, and the model and effort.
 *
 * @deprecated
 */
#[Scoped]
final class RegisterTerminalSessionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(DriverService $drivers): array
    {
        $commands = array_map(fn (TerminalDriver $driver) => $driver->hostCommand(), $drivers->terminalDrivers());

        return [
            'command' => [
                'required',
                'string',
                Rule::in($commands),
            ],
            'name' => [
                'required',
                'string',
                'max:80',
                'regex:/^[^\x00-\x1f\x7f]+$/',
            ],
            'terminal' => [
                'required',
                'string',
                'regex:/^[a-z0-9-]{4,40}$/',
            ],
            'token_digest' => [
                'required',
                'string',
                'regex:/^[0-9a-f]{64}$/',
            ],
            'model' => [
                'required',
                'string',
                'max:80',
            ],
            'effort' => [
                'required',
                'string',
                'max:40',
            ],
        ];
    }

    public function hostMachineFolder(): HostMachineFolder
    {
        return $this->attributes->get(AuthenticateHostMachineFolder::FOLDER);
    }

    public function hostCommand(): string
    {
        return $this->string('command')->value();
    }

    public function agentName(): string
    {
        return $this->string('name')->trim()->value();
    }

    public function terminalName(): string
    {
        return $this->string('terminal')->value();
    }

    public function tokenDigest(): string
    {
        return $this->string('token_digest')->value();
    }

    public function model(): string
    {
        return $this->string('model')->value();
    }

    public function effort(): string
    {
        return $this->string('effort')->value();
    }
}
