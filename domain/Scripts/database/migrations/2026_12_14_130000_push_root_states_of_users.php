<?php

declare(strict_types=1);

use App\Engine\Bus\CommandBus;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

/**
 * Gives every user who exists the root states a user has, such as the scripts root, so a script can run for them; a
 * user created later gets them when created.
 */
return new class extends Migration
{
    public function up(): void
    {
        $commands = app(CommandBus::class);

        foreach (User::query()->pluck('id') as $userId) {
            $commands->dispatch(new PushRootStatesCommand((string) $userId));
        }
    }
};
