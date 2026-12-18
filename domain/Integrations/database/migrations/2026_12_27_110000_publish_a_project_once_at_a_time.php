<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ends each publication a newer one of the project goes on beside, and keeps one going on per project.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update repository_publications
            set status = 'failed'
            where status in ('creating', 'pushing') and exists (
                select 1 from repository_publications as newer
                where newer.project_id = repository_publications.project_id
                    and newer.status in ('creating', 'pushing')
                    and newer.id > repository_publications.id
            )
            SQL);

        DB::statement(<<<'SQL'
            create unique index repository_publications_one_going_on on repository_publications (project_id)
            where status in ('creating', 'pushing')
            SQL);
    }
};
