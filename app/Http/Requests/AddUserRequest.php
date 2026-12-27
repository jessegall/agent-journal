<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Http\Requests\Concerns\HasNextStep;
use Illuminate\Container\Attributes\Scoped;

/**
 * The name and email address of a user an owner adds, and where the form goes on to.
 */
#[Scoped]
final class AddUserRequest extends UserRequest
{
    use HasNextStep;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...self::nextStepRules(),
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * The command that adds the user.
     */
    public function command(): AddUserCommand
    {
        return new AddUserCommand(
            $this->string('firstName')->trim()->toString(),
            $this->string('lastName')->trim()->toString(),
            $this->string('email')->trim()->lower()->toString(),
        );
    }
}
