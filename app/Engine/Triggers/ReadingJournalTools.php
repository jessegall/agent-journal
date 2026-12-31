<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

/**
 * The tools of the journal that only read, which nothing holds back. The hook program reads the same list from
 * resources/hooks/reading-tools.json.
 */
final readonly class ReadingJournalTools
{
    /**
     * The names of the tools.
     *
     * @var list<string>
     */
    public const array NAMES = [
        'agents_index',
        'artifacts_index',
        'artifacts_read',
        'automation_drafts_index',
        'automations_index',
        'automations_read',
        'book_pages_read',
        'books_index',
        'books_read',
        'comments_index',
        'design_systems_index',
        'documents_index',
        'documents_read',
        'folder_read',
        'help_read',
        'instructions_index',
        'integration_actions_index',
        'integration_actions_read',
        'integration_changes_read',
        'integration_definitions_read',
        'integration_proposals_read',
        'integrations_index',
        'integrations_read',
        'journal_invites_index',
        'machines_index',
        'memories_index',
        'messages_index',
        'messages_read',
        'metrics_read',
        'notes_index',
        'notes_read',
        'overview_read',
        'plan_overview',
        'plans_index',
        'plugin_checks_read',
        'plugin_files_index',
        'plugin_files_read',
        'plugin_releases_read',
        'plugin_sources_index',
        'plugins_index',
        'processes_index',
        'processes_read',
        'profiles_index',
        'projects_index',
        'questions_index',
        'script_language_read',
        'scripts_read',
        'skills_index',
        'skills_read',
        'stops_read',
        'system_log_index',
        'system_log_read',
        'tags_index',
        'tags_read',
        'task_overview',
        'tasks_index',
        'tool_descriptions_read',
        'toolkit_images_index',
        'toolkits_index',
        'uploads_read',
    ];
}
