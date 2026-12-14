<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Puts every record on GPT-6.2 Astra on GPT-6.3 Astra, which takes its place in the list of models.
     */
    public function up(): void
    {
        DB::table('profiles')->where('model', 'gpt-6.2-astra')->update(['model' => 'gpt-6.3-astra']);
    }
};
