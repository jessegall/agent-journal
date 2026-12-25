<?php

declare(strict_types=1);

use App\Engine\Domains\RevisionTimeMigration;

return new RevisionTimeMigration('book_page_revisions', 'book_pages', 'page_id');
