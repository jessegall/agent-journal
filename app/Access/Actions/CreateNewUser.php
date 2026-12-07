<?php

declare(strict_types=1);

namespace App\Access\Actions;

use App\Access\Concerns\PasswordValidationRules;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Bus\Contracts\CommandBus;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

final class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(
        private readonly ValidationFactory $validation,
        private readonly AssignmentTransaction $assignments,
        private readonly CommandBus $commands,
    ) {}

    /**
     * Validates and registers the user, with a default inbox.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $this->validation->make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ])->validate();

        return $this->assignments->run(fn (): User => $this->createWithInbox($input));
    }

    /**
     * Makes the user and the inbox it reads its messages in.
     *
     * @param  array<string, string>  $input
     */
    private function createWithInbox(array $input): User
    {
        $user = User::create($input['name'], $input['email'], $input['password']);
        $this->commands->run(new ProvisionActorInboxCommand(ActorReference::of($user), $user->name));
        $user->refresh();

        return $user;
    }
}
