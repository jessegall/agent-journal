<?php

declare(strict_types=1);

return [
    // ----------[ Approval ]----------

    'approval.changes' => 'Makes changes without asking',
    'approval.command' => 'Runs a command',
    'approval.command_in' => 'In :target · :interval',
    'approval.listens' => 'Reads another chat',
    'approval.set_from' => 'From another chat',
    'approval.writes' => 'Writes in another chat',

    // ----------[ Change Permission ]----------

    'change_permission.allow' => 'Without asking',
    'change_permission.ask' => 'Ask first',

    // ----------[ Chat ]----------

    'chat.action_gone' => 'Not available',
    'chat.approve' => 'Approve',
    'chat.automate' => 'Automate',
    'chat.choice_gone' => 'Unavailable',
    'chat.decline' => 'Decline',
    'chat.delete_question' => 'Delete :title? Its history is deleted too.',
    'chat.deleted' => 'Automation deleted',
    'chat.empty_notice.text' => 'Send a message or get a notice · At a set time, or when a word is said',
    'chat.empty_notice.title' => 'No automations',
    'chat.label' => 'Automations',
    'chat.said' => 'When “:phrase” is said',
    'chat.said_by' => 'When :name says “:phrase”',
    'chat.send_message.done' => 'Sent',
    'chat.send_message.label' => 'Send a message',
    'chat.trigger_gone' => 'Trigger unavailable',
    'chat.turn_off' => 'Pause',
    'chat.turn_on' => 'Resume',

    // ----------[ Check ]----------

    'check.default_title' => 'When :command fails',
    'check.label' => 'Check fails',
    'check.listed' => 'Check · :interval',
    'check.mcp.explanation' => 'What the command does, for a user who reads no shell: one short line, then a line starting with "- " for each thing it checks. Say whether it changes anything.',
    'check.mcp.target' => 'Where it runs: project:01J… in the folder of a project, or agent:01J… as that agent would, on its image, with the addresses its profile may reach and the secrets it can use. A secret goes in the command as its token.',
    'check.mcp.title' => 'The name. Leave it out and the automation is named after what it does.',
    'check.reason.already_running' => 'This check is already running.',
    'check.reason.cannot_start' => 'Command could not start',
    'check.reason.command_missing' => 'Command not found',
    'check.reason.exit_code' => 'Exit code :code',
    'check.reason.folder_missing' => 'Folder not found',
    'check.reason.not_executable' => 'Command not executable',
    'check.reason.not_read_only' => 'Only Docker projects',
    'check.reason.secret_missing' => 'Secret not shared with this agent',
    'check.reason.secret_unsaved' => 'Save the automation to use a secret',
    'check.reason.timed_out' => 'Timed out',
    'check.refused.run_check' => 'Run the check to trigger this automation.',
    'check.refused.target' => 'Agent or project not found, or not one of yours',
    'check.run' => 'Run check',
    'check.status.could_not_run' => 'Could not run',
    'check.status.failing' => 'Failed',
    'check.status.new' => 'Never run',
    'check.status.passing' => 'Passed',
    'check.status.running' => 'Running',
    'check.status.waiting' => 'Waiting for your machine',

    // ----------[ Check Script ]----------

    'check_script.read_of.read' => '$(cat :folder/secrets/:id)',

    // ----------[ Domain ]----------

    'domain.description' => 'What the journal does by itself when something happens or at a time you choose.',
    'domain.title' => 'Automations',

    // ----------[ Draft ]----------

    'draft.delete_question' => 'Delete this draft?',
    'draft.deleted' => 'Draft deleted',
    'draft.fill_in' => 'Required',
    'draft.group' => 'Drafts',
    'draft.label' => 'Automation',
    'draft.leave_out' => 'Remove',
    'draft.left' => '{0} Ready|{1} 1 field left|[2,*] :count fields left',
    'draft.new' => 'New automation',
    'draft.turn_on' => 'Turn on',
    'draft.turn_on_question' => 'Turn on :name?',

    // ----------[ Dto ]----------

    'dto.bounded_check.line' => 'exec timeout --kill-after=2s :secondss sh -c :word',

    // ----------[ Example ]----------

    'example.notes.line' => 'Writes down what changed this week',
    'example.notes.name' => 'Release notes',
    'example.notes.text' => "Read the tasks completed this week.\nWrite release notes in a new document, for the users of the app.",
    'example.notes.when' => 'Fridays',
    'example.plan.line' => 'Open tasks, and what needs you',
    'example.plan.name' => 'Morning plan',
    'example.plan.text' => "List the open tasks, the most urgent first.\nThen name what waits for me.\nKeep it under ten lines.",
    'example.plan.when' => 'Weekdays',
    'example.tests.command' => 'npm test',
    'example.tests.explanation' => 'Runs the tests. Changes nothing.',
    'example.tests.line' => 'Runs the tests and repairs what fails',
    'example.tests.name' => 'Fix failing tests',
    'example.tests.text' => "The tests fail. Find out why and repair it.\nRun them again before you stop.\nIs the test itself wrong? Then ask first.",
    'example.tests.when' => 'Check fails',

    // ----------[ Example Page ]----------

    'example_page.failing-tests.text' => "The tests fail. Find out why and repair it.\nRun them again before you stop.",
    'example_page.failing-tests.title' => 'Fix failing tests',
    'example_page.finished-work.action' => 'Start an agent',
    'example_page.finished-work.text' => "Look at the task that is done.\nSay what is missing, and change nothing.",
    'example_page.finished-work.title' => 'Review finished work',
    'example_page.finished-work.when' => 'Task done',
    'example_page.morning-plan.reason' => 'The agent did not start',
    'example_page.morning-plan.text' => "List the open tasks, the most urgent first.\nThen name what waits for me.",
    'example_page.morning-plan.title' => 'Morning plan',
    'example_page.package-updates.action' => 'Create a task',
    'example_page.package-updates.text' => "Update the packages of the web shop.\nRun the tests after each one.",
    'example_page.package-updates.title' => 'Update packages',
    'example_page.place' => 'Web shop',
    'example_page.release-notes.text' => "Read the tasks completed this week.\nWrite what changed in the web shop, for our customers.",
    'example_page.release-notes.title' => 'Release notes',

    // ----------[ Example Tab ]----------

    'example_tab.alerts' => 'Alerts',
    'example_tab.all' => 'All',
    'example_tab.code' => 'Code',
    'example_tab.reports' => 'Reports',
    'example_tab.tasks' => 'Tasks',

    // ----------[ Frontend ]----------

    'frontend.chat.anyone' => 'Anyone',
    'frontend.chat.at_a_time' => 'At a time',
    'frontend.chat.time_and_checks' => 'Time and checks',
    'frontend.chat.back' => 'Back',
    'frontend.chat.do' => 'Do',
    'frontend.chat.in' => 'In',
    'frontend.chat.make' => 'Create automation',
    'frontend.chat.name' => 'Name',
    'frontend.chat.new_title' => 'New automation',
    'frontend.chat.note' => 'Text (optional)',
    'frontend.chat.phrase' => 'Word or phrase',
    'frontend.chat.said' => 'Message contains',
    'frontend.chat.said_by' => 'From',
    'frontend.chat.text' => 'Message',
    'frontend.chat.this_chat' => 'This chat',
    'frontend.chat.time' => 'Time',
    'frontend.chat.to' => 'To',
    'frontend.chat.turn_on_again' => 'Choose a new time',
    'frontend.chat.when' => 'When',
    'frontend.chat.words_trigger' => 'When someone says',
    'frontend.chat.zone' => 'Time zone',
    'frontend.check.command' => 'Command',
    'frontend.check.could_not_run' => 'Could not run',
    'frontend.check.every' => 'Every',
    'frontend.check.explained_by_nobody' => 'No explanation',
    'frontend.check.failing' => 'Failed',
    'frontend.check.hand' => 'Manual',
    'frontend.check.label' => 'Check fails',
    'frontend.check.output' => 'Output',
    'frontend.check.passing' => 'Passed',
    'frontend.check.project' => 'Project',
    'frontend.check.run' => 'Run check',
    'frontend.check.running' => 'Running',
    'frontend.check.runs' => 'How often',
    'frontend.check.runs_as' => 'Runs as',
    'frontend.check.runs_in' => 'Runs in',
    'frontend.check.scripts_change' => 'Scripts it runs may change.',
    'frontend.check.secrets' => 'Secrets',
    'frontend.check.waiting' => 'Waiting for your machine',
    'frontend.draft.actions' => 'More actions',
    'frontend.draft.add' => 'Add',
    'frontend.draft.add_integration' => 'Add integration',
    'frontend.draft.approval' => 'Approval',
    'frontend.draft.ask' => 'Ask an agent',
    'frontend.draft.changed' => 'Changed',
    'frontend.draft.changes' => 'Changes',
    'frontend.draft.changes.allow' => 'Without asking',
    'frontend.draft.changes.ask' => 'Ask first',
    'frontend.draft.chat' => 'Chat',
    'frontend.draft.connect' => 'Connect another',
    'frontend.draft.day' => 'Day',
    'frontend.draft.joint.at' => 'at',
    'frontend.draft.joint.by' => 'by',
    'frontend.draft.joint.from' => 'from',
    'frontend.draft.joint.in' => 'in',
    'frontend.draft.joint.on' => 'on',
    'frontend.draft.joint.to' => 'to',
    'frontend.draft.label' => 'Draft',
    'frontend.draft.limits' => 'Limits',
    'frontend.draft.needs_you' => 'Needs you',
    'frontend.draft.never' => 'Never',
    'frontend.draft.no_integrations' => 'None',
    'frontend.draft.not_saved' => 'Not saved',
    'frontend.draft.on_day' => 'On a day',
    'frontend.draft.only_reads' => 'Only reads',
    'frontend.draft.reads_at_once' => 'Can read',
    'frontend.draft.remove_integration' => 'Remove',
    'frontend.draft.show_all' => 'Show all',
    'frontend.draft.try_again' => 'Try again',
    'frontend.draft.undo' => 'Undo',
    'frontend.draft.writing' => 'Writing',
    'frontend.history.empty' => 'No runs yet',
    'frontend.history.failed' => 'History unavailable',
    'frontend.history.label' => 'Runs',
    'frontend.history.more' => 'Show all :count',
    'frontend.history.started_at' => 'Ran :time',
    'frontend.history.until' => 'to :time',
    'frontend.limit.daily' => 'Daily',
    'frontend.limit.hourly' => 'Hourly',
    'frontend.limit.label' => 'At most',
    'frontend.limit.none' => 'No limit',
    'frontend.limit.once' => 'Once',
    'frontend.page.check' => 'Check',
    'frontend.page.integrations' => 'Integrations',
    'frontend.page.on' => 'On',
    'frontend.page.paused' => 'Paused',
    'frontend.page.state' => 'State',
    'frontend.page.text' => 'Text',
    'frontend.repeat.days' => 'On these days',
    'frontend.repeat.every_days' => '{1} Every day|[2,*] Every :count days',
    'frontend.repeat.every_hours' => '{1} Every hour|[2,*] Every :count hours',
    'frontend.repeat.every_minutes' => '{1} Every minute|[2,*] Every :count minutes',
    'frontend.repeat.hours' => 'Hours between runs',
    'frontend.repeat.label' => 'Repeats',
    'frontend.repeat.missed_all' => 'Run all',
    'frontend.repeat.missed_last' => 'Run only the last',
    'frontend.repeat.missed_times' => 'Missed runs',
    'frontend.repeat.moved' => 'Moved by daylight saving',
    'frontend.repeat.next' => 'Next',
    'frontend.repeat.no_next' => 'No more runs',
    'frontend.repeat.starts' => 'Starts',
    'frontend.repeat.type.chosen_days' => 'Custom days',
    'frontend.repeat.type.every_day' => 'Every day',
    'frontend.repeat.type.every_month' => 'Every month',
    'frontend.repeat.type.hours' => 'Every few hours',
    'frontend.repeat.type.once' => 'Once',
    'frontend.repeat.type.weekdays' => 'Weekdays',
    'frontend.repeat.until' => 'Ends',
    'frontend.start.all_examples' => 'All examples',
    'frontend.start.ask' => 'Ask an agent to build it',
    'frontend.start.examples' => 'Examples',
    'frontend.start.fresh' => 'Blank',
    'frontend.start.no_chat' => 'No chat yet',
    'frontend.start.send' => 'Send',
    'frontend.use_example.create' => 'Create :count',
    'frontend.use_example.paused' => 'Paused until you turn them on',
    'frontend.use_example.title' => 'Use this example',

    // ----------[ Instructions ]----------

    'instructions.check_output' => 'How many characters of the output of a check are kept',
    'instructions.check_seconds' => 'How many seconds a check may take',

    // ----------[ Mcp ]----------

    'mcp.all' => 'All',
    'mcp.chat' => 'The inbox ID of another chat of your user. Omit for this chat. Your user approves it first.',
    'mcp.create_place' => 'The inbox to listen in for words or send to at a time. Omit for this chat.',
    'mcp.days' => 'Days of the week, from 1 for Monday to 7 for Sunday.',
    'mcp.destination' => 'The inbox ID to send to. Omit for this chat.',
    'mcp.draft' => 'The draft ID returned by automation_drafts_index.',
    'mcp.draft_title' => 'The name. Leave it out and the draft is named after what it does.',
    'mcp.draft_trigger' => 'When it runs. Set type to time, said, event or check, and give the fields of that type: time takes localTime, timezone and repeat; said takes phrase, actorId and source; event takes key, subject and source; check takes target, command, everyMinutes and explanation.',
    'mcp.event_key' => 'Event trigger key supplied by an installed domain.',
    'mcp.condition' => 'What the trigger of this key asks, with the field names automations_create shows for it.',
    'mcp.event_subject' => 'Optional record reference in the source chat.',
    'mcp.integrations' => 'The integrations its work needs, by reference, each with an empty object, or null to leave one out; the others stay. The reference is integration: with the account of integrations_index, or integration_proposal: with the id of one you proposed.',
    'mcp.local_time' => 'Local time as YYYY-MM-DDTHH:mm.',
    'mcp.phrase' => 'The whole word or phrase to match.',
    'mcp.place' => 'The current chat reference. Leave empty to use your current chat.',
    'mcp.request_key' => 'A unique key for this request. Reuse it if the answer is lost.',
    'mcp.source' => 'The inbox ID to listen in. Omit for this chat.',
    'mcp.speaker' => 'The actor who must say the words. Omit for anyone in this chat.',
    'mcp.switch_on' => 'Whether the automation should be on.',
    'mcp.target' => 'The automation ID returned by automations_index.',
    'mcp.timezone' => 'Time zone, such as Europe/Amsterdam.',
    'mcp.tools.create.description' => 'Creates an automation in your chat, or in another chat of your user.',
    'mcp.tools.delete.description' => 'Deletes an automation in your chat, or in another chat of your user.',
    'mcp.tools.draft_create.description' => 'Starts a draft of an automation in your chat, or in another chat of your user, with what is known so far. Your user sees it at once and can fill in the rest. A draft never runs by itself.',
    'mcp.tools.draft_delete.description' => 'Deletes a draft of an automation.',
    'mcp.tools.draft_index.description' => 'Lists the drafts of automations in your chat, or in another chat of your user, each with its fields and what is left to fill in.',
    'mcp.tools.draft_run.description' => 'Runs a complete draft of yours once, now. It stays a draft.',
    'mcp.tools.draft_run.done' => 'Ran a draft',
    'mcp.tools.draft_turn_on.description' => 'Turns a complete draft of yours into an automation. It waits for your user when it needs approval.',
    'mcp.tools.draft_turn_on.done' => 'Turned on a draft',
    'mcp.tools.draft_update.description' => 'Fills in or changes only the fields you give of a draft; the others stay as they are. Null empties a field.',
    'mcp.tools.index.description' => 'Lists automations in your chat, or in another chat of your user.',
    'mcp.tools.read.description' => 'Reads an automation and its latest result. For a check also what its last run printed and its exit code.',
    'mcp.tools.run.check_started' => 'The check runs. Read its output and exit code with automations_read, under lastCheck.',
    'mcp.tools.run.description' => 'Runs an automation now, within its limit. Of a check it runs the command once, outside its hourly or daily limit; read the result with automations_read.',
    'mcp.tools.run.done' => 'Ran an automation',
    'mcp.tools.switch.description' => 'Turns an automation on or off.',
    'mcp.tools.switch.done' => 'Switched an automation',
    'mcp.tools.update.description' => 'Changes an automation in your chat, or in another chat of your user.',
    'mcp.until' => 'Last local date as YYYY-MM-DD.',
    'mcp.version' => 'The version returned by the automation tools.',

    // ----------[ Navigation ]----------

    'navigation.words' => 'schedule, repeat',

    // ----------[ Page ]----------

    'page.all' => 'All',
    'page.chat' => 'Chat',
    'page.empty' => 'No automations',
    'page.event' => 'Event',
    'page.made_by' => 'Created by :name',
    'page.made_by_you' => 'Created by you',
    'page.maker' => 'Created by',
    'page.on_days' => '{1} :dayss|[2,*] :days',
    'page.open_chat' => 'Open chat',
    'page.record' => 'Automation :number',
    'page.repeating' => ':frequency :time',
    'page.said' => '“:phrase”',
    'page.said_by' => ':name · “:phrase”',
    'page.state' => 'State',
    'page.title' => 'Automations',
    'page.unavailable_action' => 'Action unavailable',
    'page.unknown_maker' => 'Unknown',
    'page.unknown_speaker' => 'Someone',
    'page.until' => 'Until :day',

    // ----------[ Refused ]----------

    'refused.action_unavailable' => 'This action is turned off in the journal. Choose another one.',
    'refused.changed_meanwhile' => ':title changed since you opened it. Reopen it to see the latest version.',
    'refused.decision_required' => 'This automation needs approval.',
    'refused.draft_changed' => 'The draft changed. Look at it again first.',
    'refused.draft_of_someone_else' => 'Only its creator or a user can turn on this draft.',
    'refused.event_subject' => 'Choose a record in this chat.',
    'refused.hidden_character' => 'The command holds a hidden character, :letter. Write it without control, direction or zero-width characters; line ends and tabs are fine.',
    'refused.limit_reached' => 'Limit reached. It can run again at :time.',
    'refused.limit_reached.iso_format' => 'D MMM HH:mm:ss',
    'refused.maker_may_not_write' => ':maker created this and can no longer write here. Create a new one.',
    'refused.no_agent' => 'No agent in this chat',
    'refused.not_your_users_chat' => 'Choose a chat your user can write in.',
    'refused.nothing_to_say' => 'Enter at least one word.',
    'refused.outside_home' => 'Actions outside your current chat need approval. Choose an action in this chat.',
    'refused.service_owner_only' => 'Only the owner of the integration can allow all of its changes.',
    'refused.service_unavailable' => 'Integration not found, or it doesn\'t belong to the owner of this chat.',
    'refused.starts_by_itself' => 'This check of a task runs by itself. Only a user starts it by hand.',
    'refused.still_running' => 'It is still running. Try again in a moment.',
    'refused.time_passed' => 'Choose a time in the future.',
    'refused.time_skipped' => 'This time doesn\'t exist in :timezone because the clock skips it. Choose another.',
    'refused.trigger_type' => 'Choose an available trigger.',
    'refused.turned_off_by_user' => 'Your user turned this off, so only a user turns it on. Ask them if it has to run.',
    'refused.unavailable_reach' => 'Chat unavailable',
    'refused.unavailable_to_agent' => 'Choose a chat that both you and your user can write in.',
    'refused.used_once' => 'It already ran once, which is its limit. Change the limit to run it again.',
    'refused.without_home' => 'Open a chat to use automations.',

    // ----------[ Restricted ]----------

    'restricted' => 'Restricted automation',

    // ----------[ Run ]----------

    'run.actor_did_not_start' => 'Agent did not start',
    'run.chain_too_long' => 'Too many automations in a row',
    'run.changed' => 'Automation changed',
    'run.failed' => 'Unexpected error',
    'run.missed_time' => 'Missed schedule',
    'run.now' => 'Run now',
    'run.now_uses_once' => 'Run now? It runs only once.',
    'run.own_doing' => 'Stopped to avoid a loop',
    'run.skipped' => 'Skipped :count time|Skipped :count times',
    'run.word_limit' => 'Run limit reached',

    // ----------[ Run Cause ]----------

    'run_cause.event' => 'Event',
    'run_cause.run_now' => 'Run now',
    'run_cause.said' => 'Message',
    'run_cause.time' => 'Schedule',

    // ----------[ Run Status ]----------

    'run_status.cancelled' => 'Did not run',
    'run_status.failed' => 'Failed',
    'run_status.skipped' => 'Skipped',
    'run_status.stopped' => 'Stopped',
    'run_status.succeeded' => 'Done',
    'run_status.waiting' => 'Running',

    // ----------[ Service Gone ]----------

    'service_gone' => 'Deleted integration',

    // ----------[ Service Obstacle ]----------

    'service_obstacle.elsewhere' => ':name is not used in this chat',
    'service_obstacle.gone' => 'An integration was deleted',
    'service_obstacle.no_sign_in' => ':name has no sign-in',
    'service_obstacle.not_connected' => ':name is not connected',

    // ----------[ Service State ]----------

    'service_state.connected' => 'Connected',
    'service_state.elsewhere' => 'Not in this chat',
    'service_state.gone' => 'Deleted',
    'service_state.no_answer' => 'No answer',
    'service_state.not_connected' => 'Not connected',
    'service_state.sign_in_needed' => 'Sign-in needed',
    'service_state.signing_in' => 'Signing in',

    // ----------[ Settings ]----------

    'settings.kept_runs.description' => 'How many runs each automation keeps in its history. Older ones are deleted.',
    'settings.kept_runs.label' => 'History per automation',
    'settings.kept_runs.unit' => 'runs',
    'settings.minutes_between.description' => 'Pause between missed runs',
    'settings.minutes_between.label' => 'Time between missed runs',
    'settings.minutes_between.unit' => 'minutes',
    'settings.most_missed.description' => 'Older missed runs are skipped.',
    'settings.most_missed.label' => 'Missed runs to catch up on',
    'settings.most_missed.unit' => 'runs',

    // ----------[ Status ]----------

    'status.done' => 'Done',
    'status.needs_you' => 'Needs you',
    'status.off' => 'Paused',
    'status.on' => 'On',
    'status.trial' => 'Trial',

    // ----------[ Time Trigger ]----------

    'time_trigger.list_label.iso_format' => 'D MMM YYYY HH:mm',
    'time_trigger.page_label.day.iso_format' => 'D MMM YYYY',

    // ----------[ Use Example ]----------

    'use_example.created' => '{1} 1 automation created|[2,*] :count automations created',
    'use_example.deleted' => '{0} Nothing deleted|{1} 1 automation deleted|[2,*] :count automations deleted',
    'use_example.gone' => 'This example is no longer available.',
    'use_example.kept' => ':deleted. Kept, as they changed: :names',
    'use_example.needs' => 'Needs :name',
    'use_example.needs_details' => 'Needs more details',
    'use_example.needs_project' => 'Needs a project',
];
