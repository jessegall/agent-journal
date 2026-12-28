<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds plain_words, a name in small letters without accents or punctuation, and first_word, the first of those, for an
     * index on the names a long text can hold. Their own search path keeps Postgres from writing them out in the query,
     * where they would lose their cost, and an index would no longer be chosen.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            create or replace function plain_words(name text) returns text
            language sql immutable strict parallel safe cost 1000 set search_path = ''
            return btrim(regexp_replace(translate(
                lower(name),
                'àáâãäåçèéêëìíîïñòóôõöùúûüýÿ',
                'aaaaaaceeeeiiiinooooouuuuyy'
            ), '[^a-z0-9]+', ' ', 'g'))
            SQL);

        DB::statement(<<<'SQL'
            create or replace function first_word(name text) returns text
            language sql immutable strict parallel safe cost 1000 set search_path = ''
            return split_part(public.plain_words(name), ' ', 1)
            SQL);
    }
};
