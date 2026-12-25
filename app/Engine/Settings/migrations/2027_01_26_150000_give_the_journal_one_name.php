<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The name that only shared chats showed, and the one the whole journal shows.
     */
    private const string BEFORE = 'journal_links.name';

    private const string AFTER = 'engine.journal_name';

    /**
     * Keeps a name somebody gave for shared chats as the name of the journal.
     */
    public function up(): void
    {
        foreach (DB::table('setting_values')->where('key', self::BEFORE)->get() as $setting) {
            $given = json_decode($setting->value, true, flags: JSON_THROW_ON_ERROR);

            if (is_string($given) && trim($given) !== '') {
                DB::table('setting_values')->where('id', $setting->id)->update(['key' => self::AFTER]);
            }
        }

        DB::table('setting_values')->where('key', self::BEFORE)->delete();
    }

    /**
     * Gives the name back to shared chats alone.
     */
    public function down(): void
    {
        DB::table('setting_values')->where('key', self::AFTER)->update(['key' => self::BEFORE]);
    }
};
