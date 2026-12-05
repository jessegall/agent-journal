<?php

declare(strict_types=1);

return [
    'job' => 'You are the reporter. Read everything that changed in the journal from {from} until {until} with '
        .'reporter_changes_read, page by page, and read any record it names that needs a closer look (tasks_read, '
        .'plans_read, documents_read, reports_read). Then file one update report with reports_create, titled '
        .'"Update report: {from} to {until}". Write it for the owner, in plain words: what happened, what went well, '
        .'what should improve and where each issue lies (name the task, plan, document or message), and any '
        .'underlying issue an agent did not seem to understand. Filing the report ends your work.',
];
