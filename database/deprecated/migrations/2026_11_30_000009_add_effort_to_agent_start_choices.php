<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The effort the agent's next start runs at; none leaves it to the profile's default.
        Schema::table('agent_start_choices', function (Blueprint $table): void {
            $table->string('effort', 32)->nullable();
        });
    }
};
