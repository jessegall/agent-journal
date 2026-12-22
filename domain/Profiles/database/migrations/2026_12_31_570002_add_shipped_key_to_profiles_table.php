<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marks the profiles the journal ships, so each install can bring them in line with its release and leave a user's own
 * profiles alone.
 */
return new class extends Migration
{
    /**
     * The shipped profiles the first user got, by the key each is shipped under and its name then.
     */
    private const array SHIPPED = ['main-agent' => 'Coordinator', 'reviewer' => 'Reviewer', 'researcher' => 'Researcher'];

    /**
     * Adds the key and gives it to the oldest offered profile of each shipped name.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->string('shipped_key')->nullable()->unique();
        });

        foreach (self::SHIPPED as $key => $name) {
            $id = DB::table('profiles')->whereNull('key')->where('name', $name)->orderBy('created_at')->value('id');

            if ($id !== null) {
                DB::table('profiles')->where('id', $id)->update(['shipped_key' => $key]);
            }
        }
    }
};
