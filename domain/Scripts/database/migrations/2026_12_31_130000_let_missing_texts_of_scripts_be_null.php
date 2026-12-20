<?php

declare(strict_types=1);

use App\Engine\Domains\BlankTextMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends BlankTextMigration
{
    /**
     * Also lets one name stand once where the value has no script or no actor.
     */
    #[Override]
    public function up(): void
    {
        parent::up();

        Schema::table('script_store_values', function (Blueprint $table): void {
            $table->dropUnique(['script_id', 'actor_id', 'name']);

            $table->unique(['script_id', 'actor_id', 'name'])->nullsNotDistinct();
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function columns(): array
    {
        return [
            'script_store_values' => ['script_id', 'actor_id'],
            'scripts' => ['binding_type', 'binding_id'],
        ];
    }
};
