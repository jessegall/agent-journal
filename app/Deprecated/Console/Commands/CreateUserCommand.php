<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Access\Commands\RegisterUser\RegisterUserCommand;
use App\Deprecated\Access\Concerns\PasswordValidationRules;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use Illuminate\Console\Command;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\Rule;

/**
 * @deprecated
 */
final class CreateUserCommand extends Command
{
    use PasswordValidationRules;

    protected $signature = 'access:user-create
        {name : The name the user is shown by}
        {email : The address the user signs in with}';

    protected $description = 'Create a user account with its own service; the password is asked for';

    public function handle(ValidationFactory $validation, JournalCommandDispatcher $commands): int
    {
        $password = (string) $this->secret('Password');
        $name = (string) $this->argument('name');
        $email = (string) $this->argument('email');

        $input = [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ];

        $validation->make($input, $this->rules())->validate();

        $command = new RegisterUserCommand($name, $email, $password);
        $user = $commands->run(RegisterUserCommand::WORK, $command)->get();

        $this->info("Created user {$user->id}.");

        return self::SUCCESS;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ];
    }
}
