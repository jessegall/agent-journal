<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * A record is held only through its assignment, so no claim authorization is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('claim_authorizations');
    }
};
