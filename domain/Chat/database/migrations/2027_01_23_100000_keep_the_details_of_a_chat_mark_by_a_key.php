<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The key of each detail, by the words it was kept under before.
     */
    private const array KEYS = [
        'Looked for' => 'given',
        'Result' => 'result',
        'Refused' => 'refusal',
    ];

    /**
     * Names every kept detail by its key in place of its words.
     */
    public function up(): void
    {
        foreach (self::KEYS as $words => $key) {
            DB::update(<<<'SQL'
                update chat_marks set details = (
                    select jsonb_agg(
                        case when detail->>'label' = ? then detail || jsonb_build_object('label', ?::text) else detail end
                        order by place
                    )
                    from jsonb_array_elements(details) with ordinality as kept(detail, place)
                )
                where details @> jsonb_build_array(jsonb_build_object('label', ?::text))
                SQL, [$words, $key, $words]);
        }
    }
};
