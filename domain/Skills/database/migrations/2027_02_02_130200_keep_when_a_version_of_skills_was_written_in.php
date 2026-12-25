<?php

declare(strict_types=1);

use App\Engine\Domains\RevisionTimeMigration;

return new RevisionTimeMigration('skill_revisions', 'skills', 'skill_id');
