<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Engine\Actors\Dtos\CreateFirstUser;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds the owner's sign-in for a development journal, from journal.owner; every other record is made through the app.
 */
final class DatabaseSeeder extends Seeder
{
    /**
     * Creates the owner, the journal's first user, unless a user exists already.
     */
    public function run(): void
    {
        if (User::query()->exists()) {
            return;
        }

        $name = (string) config('journal.owner.name');
        $email = (string) config('journal.owner.email');
        $password = (string) config('journal.owner.password');

        $data = CreateFirstUser::from([
            'firstName' => $name,
            'lastName' => '',
            'email' => $email,
            'password' => $password,
        ]);

        User::createFirst($data);
    }
}
