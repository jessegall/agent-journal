<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeds nothing: the journal's first user is made on the setup page, and every other record through the app.
 */
final class DatabaseSeeder extends Seeder
{
    /**
     * Leaves the database as the migrations made it.
     */
    public function run(): void {}
}
