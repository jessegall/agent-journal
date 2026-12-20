<?php

declare(strict_types=1);

use App\Engine\Domains\BlankTextMigration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends BlankTextMigration
{
    /**
     * Also drops the folder of an import, and the blank defaults of its branch and commit.
     */
    #[Override]
    public function up(): void
    {
        parent::up();

        DB::statement('alter table repository_imports alter branch drop default, alter commit drop default');

        if (Schema::hasColumn('repository_imports', 'folder')) {
            Schema::dropColumns('repository_imports', ['folder']);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function columns(): array
    {
        return [
            'repository_imports' => ['note'],
            'repository_publications' => ['note'],
        ];
    }
};
