<?php

declare(strict_types=1);

use App\Engine\Domains\RevisionTimeMigration;

return new RevisionTimeMigration('document_revisions', 'documents', 'document_id');
