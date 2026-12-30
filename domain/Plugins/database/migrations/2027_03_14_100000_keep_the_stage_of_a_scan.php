<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new #[RunsBesideOldVersion('It adds a column that may be empty and one with a default, which the installed version leaves out.')]
class extends Migration
{
    public function up(): void
    {
        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->string('stage')->nullable();

            $table->unsignedSmallInteger('stage_percentage')->default(0);
        });
    }
};
