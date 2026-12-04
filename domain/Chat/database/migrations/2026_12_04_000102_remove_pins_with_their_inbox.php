<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setDeleteAction('cascade');
    }

    public function down(): void
    {
        $this->setDeleteAction('restrict');
    }

    private function setDeleteAction(string $action): void
    {
        Schema::table('message_pins', function (Blueprint $table) use ($action): void {
            $table->dropForeign(['inbox_id']);
            $table->foreign('inbox_id')->references('id')->on('inboxes')->onDelete($action);
        });
    }
};
