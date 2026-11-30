<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A new chat takes its first message in its composer, so the delivery and retry of a first message have no table.
        Schema::dropIfExists('first_message_deliveries');
    }
};
