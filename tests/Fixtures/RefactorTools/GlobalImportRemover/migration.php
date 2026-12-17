<?php

declare(strict_types=1);

use stdClass;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $row = new stdClass();
        $row->name = 'shelf';
    }
};
