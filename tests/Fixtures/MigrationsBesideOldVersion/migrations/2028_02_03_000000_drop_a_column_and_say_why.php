<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\HoldsRequests;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new #[HoldsRequests('The column has to go before the new code writes.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('records', static function (Blueprint $table): void {
            $table->dropColumn('title');
        });
    }
};
