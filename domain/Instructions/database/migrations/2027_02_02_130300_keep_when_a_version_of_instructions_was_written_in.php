<?php

declare(strict_types=1);

use App\Engine\Domains\RevisionTimeMigration;

return new RevisionTimeMigration('user_instruction_revisions', 'user_instructions', 'user_instruction_id');
