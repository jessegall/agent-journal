<?php

declare(strict_types=1);

use App\Engine\Domains\BlankTextMigration;
use Illuminate\Support\Facades\Schema;

return new class extends BlankTextMigration
{
    /**
     * Also drops the stage of an attempt and the last line of a build.
     */
    #[Override]
    public function up(): void
    {
        parent::up();

        if (Schema::hasColumn('toolkit_attempts', 'stage')) {
            Schema::dropColumns('toolkit_attempts', ['stage']);
        }

        if (Schema::hasColumn('toolkit_builds', 'last_line')) {
            Schema::dropColumns('toolkit_builds', ['last_line']);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function columns(): array
    {
        return [
            'toolkit_attempts' => ['tail'],
            'toolkit_probes' => ['tail'],
        ];
    }
};
