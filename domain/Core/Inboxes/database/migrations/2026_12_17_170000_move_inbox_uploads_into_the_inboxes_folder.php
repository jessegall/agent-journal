<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Moves the files given in inboxes from the folder chats to the folder inboxes, with the paths the uploads keep.
     */
    public function up(): void
    {
        $disk = Storage::disk('uploads');

        foreach ($disk->directories('chats') as $folder) {
            $disk->move($folder, 'inboxes/'.basename($folder));
        }

        DB::statement("update uploads set stored_path = 'inboxes/' || substr(stored_path, 7) where stored_path like 'chats/%'");
    }
};
