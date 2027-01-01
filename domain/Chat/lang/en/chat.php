<?php

declare(strict_types=1);

return [
    // ----------[ Access ]----------

    'access.not_owner' => 'Only the owner of this chat can do this',
    'access.reads_along' => 'Read-only',

    // ----------[ Action Marks ]----------

    'action_marks.journal' => 'Used the journal',
    'action_marks.process' => 'Process',

    // ----------[ Actions ]----------

    'actions.label' => 'New chat',

    // ----------[ Agent Bar ]----------

    'agent_bar.idle' => 'Idle',
    'agent_bar.line' => ':driver · :model',
    'agent_bar.local_line' => ':driver · :model · Your machine',
    'agent_bar.menu_label' => 'Agent menu',
    'agent_bar.needs_you' => 'Needs you',
    'agent_bar.offline' => 'Offline',
    'agent_bar.stopping_label' => 'Stopping',
    'agent_bar.thinking_label' => 'Thinking',
    'agent_bar.until_back' => 'Agent offline',
    'agent_bar.waiting_label' => 'Waiting',
    'agent_bar.working_label' => 'Working',

    // ----------[ Agent Change ]----------

    'agent_change.account' => 'Account',
    'agent_change.busy' => ':model overloaded · Switched to :next',
    'agent_change.busy_again' => ':model overloaded · Trying again',
    'agent_change.effort' => 'Effort',
    'agent_change.model' => 'Model',
    'agent_change.no_usage_left' => ':provider usage limit reached',
    'agent_change.new_session' => 'New session · Earlier session not found',
    'agent_change.not_started' => 'Not started',
    'agent_change.queued' => 'Queued',
    'agent_change.reading' => 'Reading chat',
    'agent_change.sign_in' => 'Sign in',
    'agent_change.signed_out' => 'Signed out',

    // ----------[ Agent Chat ]----------

    'agent_chat.open_chat' => 'Open chat',
    'agent_chat.show_panel' => 'Show :panel',

    // ----------[ Agent Compaction ]----------

    'agent_compaction.auto' => 'Auto',
    'agent_compaction.largest' => ':size · Maximum for :model',
    'agent_compaction.of_main_agent' => ':size · Main agent',
    'agent_compaction.title' => 'Compact at',
    'agent_compaction.title_next_start' => 'Compact at · Next start',
    'agent_compaction.window' => ':size',

    // ----------[ Agent Mark ]----------

    'agent_mark.line' => ':state · :driver · :model',

    // ----------[ Agent Menu ]----------

    'agent_menu.earlier_session' => 'Earlier session',
    'agent_menu.machine_sign_in' => 'Your machine',
    'agent_menu.new_session' => 'New session',
    'agent_menu.only_in_docker' => 'Only in Docker',
    'agent_menu.used' => ':percent% used',

    // ----------[ Agent Message ]----------

    'agent_message.finished' => 'Done',
    'agent_message.names_between' => ' and ',
    'agent_message.working' => ':name is working',

    // ----------[ Archived Notice ]----------

    'archived_notice.title' => 'No archived chats',

    // ----------[ Author ]----------

    'author.journal_name' => 'Journal',

    // ----------[ Belongings ]----------

    'belongings' => '{1} :count chat|[2,*] :count chats',

    // ----------[ Brief ]----------

    'brief.reported' => ':name reported on :record',
    'brief.reported_hidden' => 'Reported on a record',

    // ----------[ Bulk Message ]----------

    'bulk_message.agents' => '{1} 1 agent|[2,*] :count agents',

    // ----------[ Card Value ]----------

    'card_value.waits_for_you' => 'Needs you',

    // ----------[ Changed File Menu ]----------

    'changed_file_menu.copy_path' => 'Copy path',
    'changed_file_menu.hide_changes' => 'Hide changes',
    'changed_file_menu.show_changes' => 'Show changes',

    // ----------[ Chat Actions ]----------

    'chat_actions.add_to_favorites' => 'Add to Favorites',
    'chat_actions.archive' => 'Archive',
    'chat_actions.archived' => 'Chat archived',
    'chat_actions.close_all_tabs' => 'Close all',
    'chat_actions.close_left_tabs' => 'Close to the left',
    'chat_actions.close_other_tabs' => 'Close others',
    'chat_actions.close_right_tabs' => 'Close to the right',
    'chat_actions.close_tab' => 'Close',
    'chat_actions.delete_line' => 'Deletes all its messages. This can’t be undone.',
    'chat_actions.delete_question' => 'Delete “:name”?',
    'chat_actions.deleted' => 'Chat deleted',
    'chat_actions.pin_tab' => 'Pin tab',
    'chat_actions.remove_from_favorites' => 'Remove from Favorites',
    'chat_actions.renamed' => 'Chat renamed',
    'chat_actions.unarchive' => 'Unarchive',
    'chat_actions.unarchived' => 'Chat unarchived',
    'chat_actions.unpin_tab' => 'Unpin tab',

    // ----------[ Chat Mark Refused ]----------

    'chat_mark_refused.not_own' => 'You can only delete a Working mark.',
    'chat_mark_refused.occurrence_taken' => 'This mark was already written by something else.',
    'chat_mark_refused.other_chat' => 'You can only mark the chat you are working in.',
    'chat_mark_refused.run_ended' => 'This run has stopped, so it writes no new marks.',
    'chat_mark_refused.system_type' => 'Only the journal writes this kind of mark. Use Working for your own.',
    'chat_mark_refused.unknown_source' => 'This mark does not match the action it names.',

    // ----------[ Chat Preference Refused ]----------

    'chat_preference_refused.not_member' => 'You’re not a member of this chat.',

    // ----------[ Chat Section ]----------

    'chat_section.favorites' => 'Favorites',
    'chat_section.others' => 'Other chats',

    // ----------[ Chat Start ]----------

    'chat_start.add_account_label' => 'Add account',
    'chat_start.no_account' => 'Add an account to run an agent',
    'chat_start.send_label' => 'Send',

    // ----------[ Chat Start Refused ]----------

    'chat_start_refused.unknown_folder' => 'That folder is no longer available.',
    'chat_start_refused.unknown_choice' => 'That :choice is no longer available.',
    'chat_start_refused.unknown_project' => 'No project with this id is ready to work in, so no chat was started. Take the id from projects_index, or leave the project out for a chat without one. A project that was just created needs a moment before its files are ready.',
    'chat_start_refused.chat_gone' => 'This chat was deleted.',
    'chat_start_refused.key_reused' => 'This key started a chat with other choices before. Use a new key for another chat.',
    'chat_start_refused.machines_unavailable' => 'Connected machines are unavailable.',
    'chat_start_refused.machine_needs_project' => 'Select a project and open its folder on the machine.',
    'chat_start_refused.worktree_needs_project' => 'Select a project for the separate copy.',
    'chat_start_refused.worktree_needs_server' => 'Select Docker to start the chat in a separate copy.',
    'chat_start_refused.without_held_account' => 'The new agent needs a :provider account in the journal: yours is the sign-in on the user\'s own machine. Ask the user to add one on the Accounts page.',
    'chat_start_refused.without_user' => 'Only an agent that works in a chat with a user starts a new chat. Tell the agent you work for that one is needed.',

    // ----------[ Choices ]----------

    'choices.found' => 'Chats',
    'choices.open' => 'Open',
    'choices.recent' => 'Recent',

    // ----------[ Command Card ]----------

    'command_card.failed' => 'Failed · Exit :code · :time',
    'command_card.failed_at' => 'Failed at :percentage% · Exit :code · :time',
    'command_card.finished' => 'Done · :time',
    'command_card.label' => 'Process',
    'command_card.nothing_printed' => 'No output',
    'command_card.numbered_label' => ':type · #:number',
    'command_card.output_when_ended' => 'Output shown when done',
    'command_card.passed' => 'Done · :time',
    'command_card.running' => 'Running · :time',
    'command_card.running_now' => 'Running now: :processes',
    'command_card.stop' => 'Stop',
    'command_card.stopped' => 'Stopped · :time',
    'command_card.stopped_at' => 'Stopped at :percentage% · :time',
    'command_card.stopping' => 'Stopping · :time',
    'command_card.waiting' => 'Queued',

    // ----------[ Conversation ]----------

    'conversation.composer_placeholder' => 'Write a message',
    'conversation.empty_text' => 'No messages yet',
    'conversation.send_label' => 'Send',

    // ----------[ Dock ]----------

    'dock.close_finished_label' => 'Close all done',
    'dock.close_label' => 'Close card',
    'dock.from_label' => 'From: :chat',
    'dock.label' => 'Dock',
    'dock.overflow_label' => '{1} :count more|[2,*] :count more',
    'dock.pin_label' => 'Pin',
    'dock.unpin_label' => 'Unpin',
    'dock.window_label' => 'Undock',

    // ----------[ Dock Form ]----------

    'dock_form.chats' => 'Chats',
    'dock_form.label' => 'Dock in chat',
    'dock_form.no_chats' => 'No chats yet',
    'dock_form.none_found' => 'No matches',
    'dock_form.search' => 'Find a chat',

    // ----------[ Dock Item ]----------

    'dock_item.created_notice' => 'Docked',

    // ----------[ Dock Item Refused ]----------

    'dock_item_refused.gone' => 'This cannot be shown in this chat.',
    'dock_item_refused.no_chat' => 'No user reads the chat you work in, so there is nowhere to dock this.',
    'dock_item_refused.no_room' => 'Dock full · Close or unpin a card',
    'dock_item_refused.not_docked' => 'This is not docked in your chat.',
    'dock_item_refused.pinned' => 'The user keeps this card here. Ask them to close it.',
    'dock_item_refused.waiting' => 'This card waits for the user. It closes when they answer.',

    // ----------[ Domain ]----------

    'domain.description' => 'Chat with agents, share files and follow their work.',
    'domain.title' => 'Chat',

    // ----------[ Empty Notice ]----------

    'empty_notice.title' => 'No chats yet',

    // ----------[ File Actions ]----------

    'file_actions.delete_confirm' => 'Delete this file? This can’t be undone.',
    'file_actions.deleted' => 'File deleted',
    'file_actions.download' => 'Download',
    'file_actions.move_to_shared' => 'Move to shared folder',
    'file_actions.moved_to_shared' => 'Moved to shared folder',
    'file_actions.open_chat' => 'Open chat',

    // ----------[ File Menu ]----------

    'file_menu.copy_name' => 'Copy name',

    // ----------[ File Preview ]----------

    'file_preview.notice.missing_text' => 'Ask the sender to upload it again',
    'file_preview.notice.missing_title' => 'File unavailable',
    'file_preview.notice.none_text' => ':type · :size · Download to open',
    'file_preview.notice.none_title' => 'Preview unavailable',
    'file_preview.notice.too_large_text' => ':name · :size · Download to open',
    'file_preview.notice.too_large_title' => 'File too large to preview',
    'file_preview.type.image' => ':extension image',
    'file_preview.type.markdown' => 'Markdown',
    'file_preview.type.other' => ':extension file',
    'file_preview.type.pdf' => 'PDF',
    'file_preview.type.text' => 'Text',
    'file_preview.type.unknown' => 'File',

    // ----------[ Files ]----------

    'files.empty_notice.title' => 'No files yet',
    'files.grid_view' => 'Grid',
    'files.list_view' => 'List',
    'files.reader.shared_folder' => 'Shared folder',
    'files.reader.size' => 'Size',
    'files.reader.uploaded' => 'Uploaded',
    'files.reader.uploaded_by' => 'Uploaded by',
    'files.reader.used_in' => 'Used in',
    'files.tile_line' => ':type · :size · :uploader',
    'files.title' => 'Files',

    // ----------[ Floating Card Menu ]----------

    'floating_card_menu.open_chat' => 'Open chat',

    // ----------[ Frontend ]----------

    'frontend.share.users' => 'Users',
    'frontend.share.users_line' => 'People with an account',
    'frontend.agent_change.ready' => 'Ready',
    'frontend.agent_change.starting' => 'Starting',
    'frontend.agent_change.until' => 'until :time',
    'frontend.agent_menu.add_account' => 'Add account',
    'frontend.agent_menu.context_and_usage' => 'Context and usage',
    'frontend.agent_menu.effort' => 'Effort',
    'frontend.agent_menu.label' => 'Agent',
    'frontend.agent_menu.no_account' => 'No account',
    'frontend.agent_menu.permissions' => 'Permissions',
    'frontend.composables.use_chat_switcher_shortcut.find_a_chat' => 'Find or open a chat',
    'frontend.connection.agents_here' => 'Agents',
    'frontend.connection.away' => 'Offline',
    'frontend.connection.away_since' => 'Offline since :time',
    'frontend.connection.ended' => 'Closed',
    'frontend.connection.waiting' => 'Waiting',
    'frontend.connection.waiting_for_you' => 'Needs you',
    'frontend.conversation.answer.new' => 'New reply',
    'frontend.conversation.answer.picture' => 'Image',
    'frontend.conversation.answer.to' => 'Reply to :name',
    'frontend.conversation.answer.to_you' => 'Reply to you',
    'frontend.conversation.missed.count' => ':count unread',
    'frontend.conversation.missed.label' => 'Unread',
    'frontend.conversation.missed.new' => 'New',
    'frontend.conversation.missed.newest' => 'Latest',
    'frontend.conversation.missed.next' => 'Next unread',
    'frontend.conversation.missed.previous' => 'Previous unread',
    'frontend.conversation.missed.read_all' => 'Mark all as read',
    'frontend.conversation.missed.to_newest' => 'Jump to latest',
    'frontend.conversation.quote_offer.quote' => 'Quote',
    'frontend.conversation.reply_to_card' => 'Reply to :subject',
    'frontend.display.activity_panel.detailed' => 'Detailed',
    'frontend.display.activity_panel.one_line_each' => 'Compact',
    'frontend.display.activity_panel.show' => 'Show',
    'frontend.display.agent_bar.reconnecting' => 'Reconnecting…',
    'frontend.display.chat_archived.archived' => 'Archived',
    'frontend.display.done_cards_toggle.count' => ':count done',
    'frontend.display.file_edit_view.changed_lines' => 'Changed lines',
    'frontend.display.file_edit_view.closed' => 'Collapsed',
    'frontend.display.file_edit_view.files' => 'Files',
    'frontend.display.file_edit_view.lines' => 'Lines',
    'frontend.display.file_edit_view.open' => 'Expanded',
    'frontend.display.file_edit_view.whole_file' => 'Whole file',
    'frontend.display.inserted_text.gone' => 'Secret not found',
    'frontend.display.started_agent_files.count' => '{1} :count file|[2,*] :count files',
    'frontend.display.started_agent_overview.activity' => 'Activity',
    'frontend.display.started_agent_overview.brief' => 'Description',
    'frontend.display.started_agent_overview.finished_of' => ':finished of :total done',
    'frontend.display.started_agent_overview.log' => 'Log',
    'frontend.display.started_agent_overview.report' => 'Report',
    'frontend.display.started_agent_overview.show_finished' => 'Show :number done',
    'frontend.display.started_agent_overview.show_older' => 'Show :number older',
    'frontend.display.started_agent_overview.tasks' => 'Tasks',
    'frontend.display.terminal_line.load_failed' => 'Couldn\'t load',
    'frontend.display.terminal_line.loading' => 'Loading',
    'frontend.display.terminal_line.refused' => 'denied',
    'frontend.display.terminal_panel.one_line_each' => 'Compact',
    'frontend.display.terminal_panel.show' => 'Show',
    'frontend.display.terminal_panel.with_output' => 'Detailed',
    'frontend.dock.dock_back' => 'Dock',
    'frontend.dock.docked' => ':count docked',
    'frontend.dock.output' => 'Output',
    'frontend.dock.resize' => 'Resize',
    'frontend.dock.waiting' => '{1} 1 needs you|[2,*] :count need you',
    'frontend.composables.message_edits.not_saved' => 'Couldn’t save change',
    'frontend.exports.conversation.drop_files' => 'Drop files here',
    'frontend.exports.conversation.files_gone' => 'Files no longer available',
    'frontend.exports.conversation.files_lost' => 'Upload failed',
    'frontend.exports.conversation.new_messages' => 'New messages',
    'frontend.exports.conversation.to_newest' => 'Jump to latest',
    'frontend.exports.conversation.too_large' => 'Files too large to send together',
    'frontend.exports.process_mark.exit' => 'Exit :code',
    'frontend.exports.session_mark.empty' => 'Empty',
    'frontend.exports.session_mark.hook' => 'Initial context',
    'frontend.form.composer.attach_files' => 'Attach files',
    'frontend.form.composer.cancel_the_edit' => 'Cancel edit',
    'frontend.form.composer.cancel_the_reply' => 'Cancel reply',
    'frontend.form.composer.editing' => 'Editing message',
    'frontend.form.composer.key_found' => 'Possible API key detected. Save it as a secret or remove it.',
    'frontend.form.composer.replying_to' => 'Replying to',
    'frontend.form.composer.stop_hint' => 'Press Escape again to stop',
    'frontend.form.composer_files.remove_the_file' => 'Remove file',
    'frontend.form.refused_message.discard' => 'Discard',
    'frontend.form.refused_message.not_sent' => 'Not sent',
    'frontend.layout.chat_header.exit_full_screen' => 'Exit full screen',
    'frontend.layout.chat_header.full_screen' => 'Full screen',
    'frontend.layout.chat_panel_button.open' => 'Open side panel',
    'frontend.layout.hidden_tabs_button.count' => ':count more',
    'frontend.layout.hidden_tabs_button.label' => '{1} :count more chat|[2,*] :count more chats',
    'frontend.layout.hidden_tabs_button.needs_you' => 'Needs you',
    'frontend.list.activity_item.refused' => 'Denied',
    'frontend.list.agent_message.and_more' => ':name and :count more',
    'frontend.list.agent_message.to' => 'to',
    'frontend.list.bulk_message.agents' => '{1} 1 agent|[2,*] :count agents',
    'frontend.list.bulk_message.delivered' => 'Delivered to :delivered of :count',
    'frontend.list.bulk_message.receivers' => 'Recipients',
    'frontend.list.file_edit.load_failed' => 'Couldn\'t load',
    'frontend.list.file_edit.loading' => 'Loading',
    'frontend.list.file_edit.no_lines' => 'Preview unavailable',
    'frontend.list.file_edit.recorded_lines' => 'Changed lines only',
    'frontend.list.git_move.checkout' => '{1} Checkout · 1 file|[2,*] Checkout · :count files',
    'frontend.list.git_move.cherry_pick' => '{1} Cherry-pick · 1 file|[2,*] Cherry-pick · :count files',
    'frontend.list.git_move.merge' => '{1} Merge · 1 file|[2,*] Merge · :count files',
    'frontend.list.git_move.pull' => '{1} Pull · 1 file|[2,*] Pull · :count files',
    'frontend.list.git_move.rebase' => '{1} Rebase · 1 file|[2,*] Rebase · :count files',
    'frontend.list.git_move.stash' => '{1} Stash · 1 file|[2,*] Stash · :count files',
    'frontend.list.mark_facts.input' => 'Input',
    'frontend.list.mark_facts.output' => 'Output',
    'frontend.list.mark_group.steps' => ':count steps',
    'frontend.list.message.answer_requested' => 'Reply requested',
    'frontend.list.message.edited' => 'Edited',
    'frontend.list.message.important' => 'Important',
    'frontend.list.message.written_for' => 'For :name',
    'frontend.list.pending_message.sending' => 'Sending · :percentage%',
    'frontend.list.pending_message.sending_again' => 'Sending',
    'frontend.list.started_agent.before' => '{1} 1 earlier message|[2,*] :count earlier messages',
    'frontend.list.started_agent.delivered' => 'Delivered',
    'frontend.list.started_agent.hours' => ':hours h :minutes min',
    'frontend.list.started_agent.less' => 'Show less',
    'frontend.list.started_agent.message_from' => 'Message from :name',
    'frontend.list.started_agent.message_to' => 'Message to :name',
    'frontend.list.started_agent.minutes' => ':minutes min',
    'frontend.list.started_agent.more' => 'Show all :count lines',
    'frontend.list.started_agent.newest_only' => 'Show only the latest',
    'frontend.list.started_agent.open_named' => 'Open :name',
    'frontend.list.started_agent.report' => 'Report',
    'frontend.list.started_agent.report_from' => 'Report from :name',
    'frontend.list.started_agent.reports' => '{1} 1 report|[2,*] :count reports',
    'frontend.list.started_agent.started' => '{1} :name started 1 agent|[2,*] :name started :count agents',
    'frontend.list.started_agent_call.input' => 'Input',
    'frontend.list.started_agent_call.load_failed' => 'Couldn\'t load',
    'frontend.list.started_agent_call.loading' => 'Loading',
    'frontend.list.started_agent_call.no_output' => 'No output',
    'frontend.list.started_agent_call.output' => 'Output',
    'frontend.list.started_agent_log_line.important' => 'Important',
    'frontend.list.tile_view_switch.grid' => 'Grid',
    'frontend.list.tile_view_switch.list' => 'List',
    'frontend.list.tile_view_switch.view' => 'View',
    'frontend.machine_menu.connect' => 'Connect machine',
    'frontend.machine_menu.installs' => 'Installs :program',
    'frontend.machine_menu.label' => 'Machine',
    'frontend.machine_menu.needs_project' => 'Requires project',
    'frontend.machine_menu.server' => 'Docker',
    'frontend.menu.chat_switcher.all_chats' => 'All chats',
    'frontend.menu.chat_switcher.find' => 'Find a chat',
    'frontend.menu.chat_switcher.label' => 'Chats',
    'frontend.menu.chat_switcher.new_chat' => 'New chat',
    'frontend.menu.chat_switcher.new_chat_named' => 'New chat “:words”',
    'frontend.menu.chat_switcher.none' => 'No matching chats',
    'frontend.new_chat.headless' => 'Headless',
    'frontend.new_chat.in_folder' => 'Run in project folder',
    'frontend.new_chat.in_terminal' => 'Terminal',
    'frontend.new_chat.machine' => 'Machine',
    'frontend.new_chat.machine_offline' => ':machine is offline · Starts when it’s back online',
    'frontend.new_chat.new_project' => 'New project',
    'frontend.new_chat.no_account' => 'Add an account to start a chat',
    'frontend.new_chat.no_folders' => 'No projects yet',
    'frontend.new_chat.offline' => 'Offline',
    'frontend.new_chat.placeholder' => 'Describe a task',
    'frontend.new_chat.program' => 'Provider',
    'frontend.new_chat.repository' => 'Agent access to :name',
    'frontend.new_chat.run_anywhere' => 'Run in a terminal on :machine · Any folder',
    'frontend.new_chat.run_in_project' => 'Run in project folder on :machine',
    'frontend.new_chat.select_folder' => 'Select folder',
    'frontend.new_chat.send' => 'Send',
    'frontend.new_chat.start_command' => 'Run in project folder · Opens chat in terminal',
    'frontend.new_chat.terminal' => 'Your machine',
    'frontend.new_chat.waiting' => 'Waiting for command',
    'frontend.new_chat.without_asking' => 'Without asking',
    'frontend.new_chat.your_machine' => 'your machine',
    'frontend.new_chat.where' => 'Runs on',
    'frontend.open_chat.dock' => 'Dock',
    'frontend.open_chat.full_page' => 'Open full page',
    'frontend.open_chat.key_move' => 'Move',
    'frontend.open_chat.keys.close' => 'Esc',
    'frontend.open_chat.keys.open' => 'Enter',
    'frontend.open_chat.label' => 'Open chat',
    'frontend.open_chat.minimise' => 'Minimize',
    'frontend.open_chat.shortcut' => 'Ctrl J',
    'frontend.open_chat.undock' => 'Undock',
    'frontend.panel.settings.branch' => 'Branch',
    'frontend.panel.settings.notifies_when_behind' => 'Notify when out of date',
    'frontend.panel.settings.read_outside' => 'Read files outside project · Secrets excluded',
    'frontend.panel.settings.started_agents' => 'Subagents',
    'frontend.pins.close' => 'Unpin: :text',
    'frontend.pins.label' => 'Pinned',
    'frontend.pins.more' => ':count more pinned',
    'frontend.pins.new' => 'New',
    'frontend.pins.new_count' => ':count new',
    'frontend.pins.new_tab' => 'opens in a new tab',
    'frontend.pins.pinned' => 'Pinned: :text',
    'frontend.project_menu.create' => 'Create',
    'frontend.project_menu.create_named' => 'New project “:words”',
    'frontend.project_menu.find' => 'Find a project',
    'frontend.project_menu.label' => 'Project',
    'frontend.project_menu.name' => 'Project name',
    'frontend.project_menu.none' => 'No project',
    'frontend.project_menu.none_found' => 'No matching projects',
    'frontend.project_menu.search' => 'Search',
    'frontend.project_menu.workspace' => 'Folder',
    'frontend.reader.code_preview.copied' => 'Copied',
    'frontend.reader.code_preview.language_lines' => '{1} :language · 1 line|[2,*] :language · :count lines',
    'frontend.reader.code_preview.lines' => '{1} 1 line|[2,*] :count lines',
    'frontend.reader.pdf_preview.page' => 'Page :page',
    'frontend.reader.started_agent_reader.activity' => 'Activity',
    'frontend.reader.started_agent_reader.chat' => 'Chat',
    'frontend.reader.started_agent_reader.files' => 'Files',
    'frontend.reader.started_agent_reader.no_activity' => 'No activity',
    'frontend.reader.started_agent_reader.no_commands' => 'No processes',
    'frontend.reader.started_agent_reader.no_files' => 'No files changed',
    'frontend.reader.started_agent_reader.no_messages' => 'No messages',
    'frontend.reader.started_agent_reader.overview' => 'Overview',
    'frontend.reader.started_agent_reader.terminal' => 'Terminal',
    'frontend.search.group' => ':searches searches · :results',
    'frontend.search.messages' => '{1} 1 message|[2,*] :count messages',
    'frontend.search.older' => ':count older',
    'frontend.find.label' => 'Search in chat',
    'frontend.find.none' => 'No results',
    'frontend.find.count' => ':at of :total',
    'frontend.find.older' => 'Older result',
    'frontend.find.newer' => 'Newer result',
    'frontend.search.results' => '{0} No results|{1} 1 result|[2,*] :count results',
    'frontend.users.accesses' => 'Agent access',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Start a chat with an agent',

    // ----------[ Layout ]----------

    'layout.input_label' => 'Input',
    'layout.no_output_text' => 'No output',
    'layout.output_label' => 'Output',
    'layout.tabs_label' => 'Open chats',

    // ----------[ List ]----------

    'list.others_mark' => 'Shared',

    // ----------[ Listeners ]----------

    'listeners.mark_tool_use.result_label' => 'Result',

    // ----------[ Mark ]----------

    'mark.compact' => 'Compacted',
    'mark.compacting' => 'Compacting…',
    'mark.compaction_stopped' => 'Compaction stopped',
    'mark.detail_label' => 'Input',
    'mark.done' => 'Done',
    'mark.message_sent' => 'Sent a message',
    'mark.panic' => 'Rules bypassed · Next 10 steps',
    'mark.process' => 'Ran a command',
    'mark.process_gone' => 'Output deleted',
    'mark.refusal_label' => 'Denied',
    'mark.request' => 'Chat request',
    'mark.restarted' => 'Restarted',
    'mark.start' => 'Started',
    'mark.started_chat' => 'Started a chat',
    'mark.stopped' => 'Stopped',
    'mark.text' => 'This :type was deleted.',

    // ----------[ Mark Dialog ]----------

    'mark_dialog.dock' => 'Dock',
    'mark_dialog.reason_label' => 'Reason',
    'mark_dialog.unavailable' => 'Content unavailable',
    'mark_dialog.unavailable_label' => 'Details',

    // ----------[ Mark Menu ]----------

    'mark_menu.copy' => 'Copy text',

    // ----------[ Mark Preview Filter ]----------

    'mark_preview_filter.command' => 'Command',
    'mark_preview_filter.tool' => 'Tool',

    // ----------[ Mark Summary ]----------

    'mark_summary.preview_label' => 'About',
    'mark_summary.request_refused' => 'Denied',
    'mark_summary.unknown_tool' => 'Used a tool',

    // ----------[ Mark Type ]----------

    'mark_type.activity' => 'Activity',
    'mark_type.agent_change' => 'Agent changed',
    'mark_type.agent_messages' => 'Messages',
    'mark_type.bulk_message' => 'Message',
    'mark_type.record' => 'Item',
    'mark_type.refused' => 'Denied',
    'mark_type.using' => 'Tool use',
    'mark_type.work_message' => 'Message',
    'mark_type.working' => 'Working',

    // ----------[ Mcp ]----------

    'mcp.tools.close_dock_item.description' => 'Take a card out of the dock of the chat you work in. A card the user keeps there or that waits for them stays.',
    'mcp.tools.close_dock_item.done' => 'Closed a docked card',
    'mcp.tools.close_dock_item.record.description' => 'The record, such as memory:5.',
    'mcp.tools.create_dock_item.description' => 'Bring a record to the front of the dock above the message box.',
    'mcp.tools.create_dock_item.done' => 'Brought a card to the front of the dock',
    'mcp.tools.create_dock_item.record.description' => 'The record, such as memory:5 or task:12.',
    'mcp.tools.create_mark.description' => 'Draws a mark in a chat about what you are doing.',
    'mcp.tools.create_mark.inbox.description' => 'The id of the chat\'s inbox.',
    'mcp.tools.create_mark.subject.description' => 'What it is about, such as a tool or a file.',
    'mcp.tools.create_mark.type.description' => 'What you are doing.',
    'mcp.tools.create_pin.description' => 'Pin a link to something outside the journal that is ready, at the top of the chat you work in: a design, a pull request, a page of the new site. It is one short line that opens it. A record of the journal goes in the dock. Pinning the same again changes its words and puts it first.',
    'mcp.tools.create_pin.destination.description' => 'The web address it opens, which starts with https:// or http://.',
    'mcp.tools.create_pin.done' => 'Pinned something',
    'mcp.tools.create_pin.text.description' => 'A few words that say what is there, such as: The new booking page is ready. At most 120 characters.',
    'mcp.tools.delete_mark.description' => 'Takes a mark away from its chat.',
    'mcp.tools.delete_mark.mark.description' => 'The id of the mark.',
    'mcp.tools.delete_pin.description' => 'Close a pin at the top of the chat you work in, for everyone in it.',
    'mcp.tools.delete_pin.destination.description' => 'What the pin opens, exactly as it was pinned.',
    'mcp.tools.delete_pin.done' => 'Closed a pin',
    'mcp.tools.start_chat.description' => 'Starts a new chat between your user and a new agent, with your first message in it. Use it when the user asks for one, or for separate work they will follow themselves. You take no part in it: the new agent answers the user.',
    'mcp.tools.start_chat.done' => 'Started a chat',
    'mcp.tools.start_chat.effort.description' => 'How hard the new agent thinks, such as medium; as hard as you when left out.',
    'mcp.tools.start_chat.key.description' => 'A key of up to 120 characters that names this chat, so calling again with it gives back the first one. Use a new key for a new chat.',
    'mcp.tools.start_chat.message.description' => 'What the new agent is to do. It knows only what you write here.',
    'mcp.tools.start_chat.model.description' => 'The model of the new agent; yours when left out.',
    'mcp.tools.start_chat.profile.description' => 'The id of the profile it works by, from profiles_index. Its image gives the programs, and only an agent with a profile reaches the Docker of its project. Its model and effort are used unless you name others.',
    'mcp.tools.start_chat.machine.description' => 'The name of one of the user’s connected machines. Supply the project when choosing a machine.',
    'mcp.tools.start_chat.project.description' => 'The id of the project it works in, from projects_index, or from projects_create with a remote and branch for a project of a Git repository. Leave it out for a chat without a project.',
    'mcp.tools.start_chat.title.description' => 'The title of the chat, in a few words.',

    // ----------[ Message Delivery ]----------

    'message_delivery.delivered' => 'Delivered',
    'message_delivery.read' => 'Read',
    'message_delivery.replied' => 'Replied',
    'message_delivery.waiting' => 'Queued',

    // ----------[ Message Menu ]----------

    'message_menu.copy_message' => 'Copy message',
    'message_menu.delete_line' => 'The agent may already have read this',
    'message_menu.delete_named_question' => 'Delete “:name”?',
    'message_menu.delete_question' => 'Delete this message?',
    'message_menu.quote' => 'Quote',
    'message_menu.react' => 'React',
    'message_menu.reply' => 'Reply',

    // ----------[ Message Request ]----------

    'message_request.file_too_large' => 'Files can be up to :megabytes MB.',
    'message_request.too_many_files' => 'Attach up to 10 files.',

    // ----------[ Navigation ]----------

    'navigation.files_words' => 'folders',
    'navigation.label.chats' => 'Chats',
    'navigation.label.files' => 'Files',
    'navigation.words' => 'messages, conversations',

    // ----------[ Owner Groups ]----------

    'owner_groups.deleted' => ':name · Deleted',
    'owner_groups.more' => ':name +:count',
    'owner_groups.open_agent' => 'Open agent',
    'owner_groups.open_chat' => 'Open chat',

    // ----------[ Pages ]----------

    'pages.activity.empty_notice.title' => 'No activity yet',
    'pages.activity.label' => 'Activity',
    'pages.file_edits.empty_notice.title' => 'No file edits yet',
    'pages.file_edits.label' => 'File edits',
    'pages.new.title' => 'New chat',
    'pages.process.no_longer_kept' => 'Output deleted',
    'pages.processes.empty_notice.title' => 'No processes yet',
    'pages.processes.label' => 'Processes',
    'pages.started_agents.behind' => '{1} 1 commit behind|[2,*] :count commits behind',
    'pages.started_agents.did.failed' => 'Failed',
    'pages.started_agents.did.named' => ':label: :detail',
    'pages.started_agents.did.read' => '{1} Read :name|[2,*] Read :count files',
    'pages.started_agents.did.refused' => 'Denied',
    'pages.started_agents.did.write' => '{1} Edited :name|[2,*] Edited :count files',
    'pages.started_agents.empty_notice.title' => 'No subagents yet',
    'pages.started_agents.interrupted_reason' => 'Main agent stopped · No report',
    'pages.started_agents.label' => 'Subagents',
    'pages.started_agents.needs_you' => 'Needs you',
    'pages.started_agents.now.journal' => 'Using the journal',
    'pages.started_agents.now.other' => 'Using a tool',
    'pages.started_agents.now.read' => 'Reading files',
    'pages.started_agents.now.shell' => 'Running a command',
    'pages.started_agents.now.skill' => 'Reading a skill',
    'pages.started_agents.now.started_agent' => 'Starting an agent',
    'pages.started_agents.now.web' => 'Opening a web page',
    'pages.started_agents.now.write' => 'Editing files',
    'pages.started_agents.numbered' => 'Agent :number',
    'pages.started_agents.started_by' => 'Started by :parent',
    'pages.started_agents.stop' => 'Stop',
    'pages.terminal.empty_notice.title' => 'No processes yet',
    'pages.terminal.label' => 'Terminal',

    // ----------[ Panels ]----------

    'panels.label' => 'Panels',

    // ----------[ Pin ]----------

    'pin.copy_link' => 'Copy link',
    'pin.message' => 'Message',
    'pin.pin_label' => 'Pin',
    'pin.you' => 'You',

    // ----------[ Pin Form ]----------

    'pin_form.label' => 'Pin a link',
    'pin_form.link_label' => 'Link',
    'pin_form.submit' => 'Pin',
    'pin_form.text_label' => 'Label',
    'pin_form.text_placeholder' => 'Pull request, design, docs',

    // ----------[ Pin Refused ]----------

    'pin_refused.full' => 'Agents have six things pinned in this chat already. Close one first: :pinned.',
    'pin_refused.gone' => 'This cannot be pinned in this chat.',
    'pin_refused.no_chat' => 'No user reads the chat you work in, so there is nowhere to pin this.',
    'pin_refused.no_web_address' => 'Enter a URL, such as https://example.com.',
    'pin_refused.not_pinned' => 'This is not pinned in this chat.',
    'pin_refused.of_another' => 'This is already pinned by someone else, so leave that pin as it is.',
    'pin_refused.record_belongs_in_dock' => 'A pin opens a web address outside the journal. Put a record in the dock instead, with dock_items_create.',

    // ----------[ Places ]----------

    'places.at_work' => 'Working now: :names',
    'places.change' => 'Edit limit',
    'places.others' => '{1} :count other agent|[2,*] :count other agents',

    // ----------[ Process Outcome ]----------

    'process_outcome.failed' => 'Failed',
    'process_outcome.finished' => 'Stopped · Result unknown',
    'process_outcome.queued' => 'Queued',
    'process_outcome.running' => 'Running',
    'process_outcome.waiting' => 'Queued',
    'process_outcome.starting' => 'Starting',
    'process_outcome.stopped' => 'Stopped',
    'process_outcome.stopping' => 'Stopping',
    'process_outcome.success' => 'Done',

    // ----------[ Record Name ]----------

    'record_name' => 'the chat',

    // ----------[ Search Mark ]----------

    'search_mark.chats' => 'in chats',
    'search_mark.help' => 'in the help',
    'search_mark.journal' => 'in the journal',
    'search_mark.record' => 'in :record',
    'search_mark.record_unknown' => 'in an item',
    'search_mark.type' => 'in :type',

    // ----------[ Settings ]----------

    'settings.closed_command_cards_kept.description' => 'Across all chats. Older cards are deleted.',
    'settings.closed_command_cards_kept.label' => 'Process card retention',
    'settings.closed_command_cards_kept.unit' => 'cards',
    'settings.steps_kept.description' => 'Across all chats. Older steps are deleted. Messages and cards are always kept.',
    'settings.steps_kept.label' => 'Step retention',
    'settings.steps_kept.unit' => 'steps',

    // ----------[ Settings Card ]----------

    'settings_card.empty.title' => 'No settings',
    'settings_card.label' => 'Chat settings',

    // ----------[ Stop ]----------

    'stop.label' => 'Stop',

    // ----------[ Terminal Command Menu ]----------

    'terminal_command_menu.collapse' => 'Collapse',
    'terminal_command_menu.copy_command' => 'Copy command',
    'terminal_command_menu.expand' => 'Expand',

    // ----------[ Title ]----------

    'title' => 'Chats',

    // ----------[ Tool Action ]----------

    'tool_action.added_to' => 'Added :member to :holder',
    'tool_action.asked.add' => 'Add :record',
    'tool_action.asked.answer' => 'Answer :record',
    'tool_action.asked.archive' => 'Archive :record',
    'tool_action.asked.call' => 'Call :record',
    'tool_action.asked.copy' => 'Copy :record',
    'tool_action.asked.create' => 'Create :record',
    'tool_action.asked.delete' => 'Delete :record',
    'tool_action.asked.import' => 'Import :record',
    'tool_action.asked.index' => 'List :record',
    'tool_action.asked.read' => 'Read :record',
    'tool_action.asked.remove' => 'Remove :record',
    'tool_action.asked.rename' => 'Rename :record',
    'tool_action.asked.reset' => 'Reset :record',
    'tool_action.asked.restore' => 'Restore :record',
    'tool_action.asked.retry' => 'Try :record again',
    'tool_action.asked.save' => 'Save :record',
    'tool_action.asked.start' => 'Start :record',
    'tool_action.asked.stop' => 'Stop :record',
    'tool_action.asked.update' => 'Update :record',
    'tool_action.done.add' => 'Added :record',
    'tool_action.done.answer' => 'Answered :record',
    'tool_action.done.archive' => 'Archived :record',
    'tool_action.done.call' => 'Called :record',
    'tool_action.done.copy' => 'Copied :record',
    'tool_action.done.create' => 'Created :record',
    'tool_action.done.delete' => 'Deleted :record',
    'tool_action.done.import' => 'Imported :record',
    'tool_action.done.index' => 'Listed :record',
    'tool_action.done.read' => 'Read :record',
    'tool_action.done.remove' => 'Removed :record',
    'tool_action.done.rename' => 'Renamed :record',
    'tool_action.done.reset' => 'Reset :record',
    'tool_action.done.restore' => 'Restored :record',
    'tool_action.done.retry' => 'Tried :record again',
    'tool_action.done.save' => 'Saved :record',
    'tool_action.done.start' => 'Started :record',
    'tool_action.done.stop' => 'Stopped :record',
    'tool_action.done.update' => 'Updated :record',
    'tool_action.one' => 'a :record',
    'tool_action.one_with_vowel' => 'an :record',
    'tool_action.removed_from' => 'Removed :member from :holder',

    // ----------[ Tool Label ]----------

    'tool_label.journal' => 'Used the journal',
    'tool_label.messages' => '{1} 1 message|[2,*] :count messages',
    'tool_label.named' => 'Used :tool_name',
    'tool_label.results' => '{0} 0 results|{1} 1 result|[2,*] :count results',
    'tool_label.search' => 'Searched the journal',

    // ----------[ Toolbar ]----------

    'toolbar.menu_subject' => 'this chat',

    // ----------[ Search ]----------

    'search.menu_label' => 'Search in chat',

    // ----------[ Unnamed ]----------

    'unnamed' => 'New chat',

    // ----------[ Untaken News ]----------

    'untaken_news.notice' => 'Agent not responding since :since · 1 message queued|Agent not responding since :since · :count messages queued',

    // ----------[ Users ]----------

    'users.label' => 'Share',
    'users.line' => 'Invited users only',
    'users.nobody' => 'No other users yet',
    'users.not_invited' => 'Not invited',
    'users.owner_only' => 'Only the owner can invite users',
    'users.title' => 'Share chat',

    // ----------[ Work Message ]----------

    'work_message.files' => ':count file changed|:count files changed',

    // ----------[ Working Time ]----------

    'working_time.hours' => ':hours h :minutes min',
    'working_time.minutes' => '{0} < 1 min|[1,*] :count min',
];
