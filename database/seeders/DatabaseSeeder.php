<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Bus\Contracts\CommandBus;
use App\Models\User;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Seeder;

/**
 * Seeds the first user of a development journal with the login its sign-in form fills in; every other record is made
 * through the app.
 */
final class DatabaseSeeder extends Seeder
{
    public function __construct(
        private readonly CommandBus $commands,
        #[Config('journal.web.local_sign_in.name')]
        private readonly string $name,
        #[Config('journal.web.local_sign_in.email')]
        private readonly string $email,
        #[Config('journal.web.local_sign_in.password')]
        private readonly string $password,
    ) {}

    /**
     * Creates the first user, as the setup does, unless a user exists already or no development login is set.
     */
    public function run(): void
    {
        if ($this->isSeeded()) {
            return;
        }

        $this->commands->dispatch(new CreateFirstUserCommand($this->name, '', $this->email, $this->password));
    }

    /**
     * Whether it is seeded.
     */
    private function isSeeded(): bool
    {
        return User::query()->exists() || $this->email === '';
    }
}
