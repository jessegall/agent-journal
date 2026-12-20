<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renames the tables, columns and stored values of the images that drivers run on.
     */
    public function up(): void
    {
        Schema::rename('program_images', 'driver_images');

        Schema::rename('program_image_uses', 'driver_image_uses');

        Schema::table('driver_image_uses', static function (Blueprint $table): void {
            $table->renameColumn('program_image_id', 'driver_image_id');
        });

        foreach (['agent_sessions', 'driver_runs'] as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->renameColumn('program_image', 'driver_image');
            });

            DB::statement(<<<SQL
                update {$name}
                set driver_image = (driver_image - 'programs') || jsonb_build_object('commands', driver_image -> 'programs')
                where jsonb_exists(driver_image, 'programs')
                SQL);
        }

        DB::statement(<<<'SQL'
            update publication_versions
            set files = replace(files::text, '"program_home/', '"driver_home/')::jsonb
            SQL);
    }
};
