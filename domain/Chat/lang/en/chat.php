<?php

declare(strict_types=1);

return [
    // ----------[ Belongings ]----------

    'belongings' => '{1} :count chat|[2,*] :count chats',

    // ----------[ Address Request Card ]----------

    'address_request_card.label' => 'Address · :profile',

    // ----------[ Action Marks ]----------

    'action_marks.journal' => 'Journal request',
    'action_marks.process' => 'Process',

    // ----------[ Access ]----------

    'access.reads_along' => 'Read only',

    // ----------[ Actions ]----------

    'actions.label' => 'New chat',

    // ----------[ Agent Bar ]----------

    'agent_bar.idle' => 'Idle',
    'agent_bar.line' => ':driver · :model',
    'agent_bar.local_line' => ':driver · :model · local',
    'agent_bar.menu_label' => 'Agent menu',
    'agent_bar.offline' => 'Offline',
    'agent_bar.starting' => 'Starting',
    'agent_bar.stopping_label' => 'Stopping',
    'agent_bar.thinking_label' => 'Thinking',
    'agent_bar.until_back' => 'Until the agent is back',
    'agent_bar.waiting_label' => 'Waiting',
    'agent_bar.working_label' => 'Working',

    // ----------[ Agent Compaction ]----------

    'agent_compaction.auto' => 'Auto',
    'agent_compaction.title' => 'Compact window',
    'agent_compaction.window' => ':size',

    // ----------[ Agent Profile ]----------

    'agent_profile.addresses' => 'Addresses',
    'agent_profile.count' => ':label :count',
    'agent_profile.none' => 'None',

    // ----------[ Agent Chat ]----------

    'agent_chat.open_chat' => 'Open chat',
    'agent_chat.show_panel' => 'Show :panel',

    // ----------[ Agent Mark ]----------

    'agent_mark.line' => ':state · :driver · :model',

    // ----------[ Agent Place ]----------

    'agent_place.container_hint' => 'Runs in a container of the journal',
    'agent_place.local_hint' => 'Runs on your own computer',

    // ----------[ Archived Notice ]----------

    'archived_notice.text' => 'Archived chats appear here',
    'archived_notice.title' => 'No archived chats',

    // ----------[ Agent Message ]----------

    'agent_message.finished' => 'Finished',
    'agent_message.names_between' => ' and ',
    'agent_message.working' => ':name is working',

    // ----------[ Automations ]----------

    'automations.action_gone' => 'Not available now',
    'automations.trigger_gone' => 'Trigger unavailable',
    'automations.choice_gone' => 'Unavailable',
    'automations.approve' => 'Approve',
    'automations.decline' => 'Decline',
    'automations.delete_question' => 'Delete :title? Its runs go too.',
    'automations.deleted' => 'Automation deleted',
    'automations.empty_notice.text' => 'Let the journal send a message or notify you, at a time or when someone says a word.',
    'automations.empty_notice.title' => 'No automations',
    'automations.label' => 'Automations',
    'automations.said' => 'When “:phrase” is said',
    'automations.said_by' => 'When :name says “:phrase”',
    'automations.send_message.done' => 'Sent',
    'automations.send_message.label' => 'Send a message',
    'automations.turn_off' => 'Turn off',
    'automations.turn_on' => 'Turn on',

    // ----------[ Users ]----------

    'users.close_label' => 'Close',
    'users.label' => 'Users',
    'users.line' => 'Invited users only',
    'users.nobody' => 'No other users yet',
    'users.not_invited' => 'Not invited',
    'users.title' => 'Users in this chat',

    // ----------[ Frontend ]----------

    'frontend.automations.anyone' => 'Anyone',
    'frontend.automations.at_a_time' => 'At a time',
    'frontend.automations.cancel' => 'Cancel',
    'frontend.automations.create' => 'Create',
    'frontend.automations.delete' => 'Delete',
    'frontend.automations.do' => 'Do',
    'frontend.automations.edit' => 'Edit',
    'frontend.automations.edit_title' => 'Edit automation',
    'frontend.automations.make' => 'Make automation',
    'frontend.automations.when_this_is_said' => 'When this is said…',
    'frontend.automations.find_zone' => 'Find a time zone',
    'frontend.automations.in' => 'In',
    'frontend.automations.interval' => 'Every :hours h',
    'frontend.automations.name' => 'Name',
    'frontend.automations.name_placeholder' => 'Release watch',
    'frontend.automations.new' => 'New',
    'frontend.automations.new_title' => 'New automation',
    'frontend.automations.note' => 'Text (optional)',
    'frontend.automations.phrase' => 'Word or words',
    'frontend.automations.phrase_placeholder' => 'blocked',
    'frontend.automations.said' => 'When this is said',
    'frontend.automations.said_by' => 'Said by',
    'frontend.automations.save' => 'Save',
    'frontend.automations.text' => 'Message',
    'frontend.automations.this_chat' => 'This chat',
    'frontend.automations.time' => 'Time',
    'frontend.automations.to' => 'To',
    'frontend.automations.turn_on_again' => 'Choose a new time',
    'frontend.automations.when' => 'When',
    'frontend.automations.zone' => 'Time zone',
    'frontend.conversation.answer.picture' => 'Picture',
    'frontend.conversation.answer.to' => 'To :name',
    'frontend.conversation.answer.to_you' => 'To you',
    'frontend.conversation.answer.new' => 'New',
    'frontend.conversation.missed.count' => ':count missed',
    'frontend.conversation.missed.label' => 'Missed',
    'frontend.conversation.missed.new' => 'New',
    'frontend.conversation.missed.newest' => 'Newest',
    'frontend.conversation.missed.next' => 'Next missed',
    'frontend.conversation.missed.previous' => 'Previous missed',
    'frontend.conversation.missed.read_all' => 'Read all',
    'frontend.conversation.missed.to_newest' => 'Newest message',
    'frontend.conversation.quote_offer.quote' => 'Quote',
    'frontend.list.agent_message.and_more' => ':name and :count more',
    'frontend.list.agent_message.count' => ':count messages',
    'frontend.list.agent_message.to' => 'to',
    'frontend.list.subagent.before' => '{1} 1 earlier message|[2,*] :count earlier messages',
    'frontend.list.subagent.delivered' => 'Delivered',
    'frontend.list.subagent.hours' => ':hours h :minutes min',
    'frontend.list.subagent.less' => 'Show less',
    'frontend.list.subagent.message_of' => 'Message from :name',
    'frontend.list.subagent.message_to' => 'Message to :name',
    'frontend.list.subagent.minutes' => ':minutes min',
    'frontend.list.subagent.more' => 'Show all :count lines',
    'frontend.list.subagent.newest_only' => 'Show only the latest',
    'frontend.list.subagent.open' => 'Open',
    'frontend.list.subagent.open_named' => 'Open :name',
    'frontend.list.subagent.read' => 'Read',
    'frontend.list.subagent.report' => 'Report',
    'frontend.list.subagent.report_of' => 'Report from :name',
    'frontend.list.subagent.reports' => ':count reports',
    'frontend.list.subagent.started' => ':name started :count agents',
    'frontend.list.subagent_log_line.important' => 'Important',
    'frontend.pins.close' => 'Close: :text',
    'frontend.pins.label' => 'Pinned at the top',
    'frontend.pins.more' => ':count more pinned',
    'frontend.pins.new' => 'New',
    'frontend.pins.new_count' => ':count new',
    'frontend.pins.new_tab' => 'opens in a new tab',
    'frontend.pins.pinned' => 'Pinned: :text',
    'frontend.dialog.mark.close' => 'Close',
    'frontend.menu.chat_switcher.all_chats' => 'All chats',
    'frontend.menu.chat_switcher.find' => 'Find a chat',
    'frontend.menu.chat_switcher.label' => 'Chats',
    'frontend.menu.chat_switcher.new_chat' => 'New chat',
    'frontend.menu.chat_switcher.new_chat_named' => 'New chat “:words”',
    'frontend.menu.chat_switcher.none' => 'No matching chats',
    'frontend.open_chat.close' => 'Close',
    'frontend.open_chat.dock' => 'Dock',
    'frontend.open_chat.full_page' => 'Open full page',
    'frontend.open_chat.key_close' => 'Close',
    'frontend.open_chat.key_move' => 'Move',
    'frontend.open_chat.key_open' => 'Open',
    'frontend.open_chat.keys.close' => 'Esc',
    'frontend.open_chat.keys.open' => 'Enter',
    'frontend.open_chat.label' => 'Open chat',
    'frontend.open_chat.minimise' => 'Minimise',
    'frontend.open_chat.shortcut' => 'Ctrl J',
    'frontend.open_chat.undock' => 'Undock',
    'frontend.search.group' => ':searches searches · :results',
    'frontend.search.more' => ':count more',
    'frontend.search.results' => '{0} No results|{1} 1 result|[2,*] :count results',
    'frontend.composables.use_chat_switcher_shortcut.find_a_chat' => 'Find or open a chat',
    'frontend.layout.chat_panel_button.open' => 'Open :panel',
    'frontend.layout.hidden_tabs_button.label' => '{1} :count more chat|[2,*] :count more chats',
    'frontend.layout.hidden_tabs_button.needs_you' => 'Needs you',
    'frontend.display.activity_panel.one_line_each' => 'One line each',
    'frontend.display.activity_panel.show' => 'Show',
    'frontend.display.activity_panel.with_input_and_output' => 'With input and output',
    'frontend.display.done_cards_toggle.count' => ':count finished',
    'frontend.display.file_edit_view.changed_lines' => 'Changed lines',
    'frontend.display.file_edit_view.closed' => 'Closed by default',
    'frontend.display.file_edit_view.files' => 'Files',
    'frontend.display.file_edit_view.lines' => 'Lines',
    'frontend.display.file_edit_view.open' => 'Open by default',
    'frontend.display.file_edit_view.whole_file' => 'Whole file',
    'frontend.display.agent_bar.reconnecting' => 'Reconnecting…',
    'frontend.display.subagent_files.count' => '{1} :count file|[2,*] :count files',
    'frontend.display.subagent_overview.activity' => 'Activity',
    'frontend.display.subagent_overview.brief' => 'Brief',
    'frontend.display.subagent_overview.finished_of' => ':finished of :total finished',
    'frontend.display.subagent_overview.log' => 'Log',
    'frontend.display.subagent_overview.report' => 'Report',
    'frontend.display.subagent_overview.show_finished' => 'Show :number finished',
    'frontend.display.subagent_overview.show_older' => 'Show :number older',
    'frontend.display.subagent_overview.tasks' => 'Tasks',
    'frontend.display.terminal_line.load_failed' => 'Not loaded',
    'frontend.display.terminal_line.loading' => 'Loading',
    'frontend.display.terminal_line.refused' => 'refused',
    'frontend.display.terminal_line.retry' => 'Retry',
    'frontend.display.terminal_panel.one_line_each' => 'One line each',
    'frontend.display.terminal_panel.show' => 'Show',
    'frontend.display.terminal_panel.with_output' => 'With output',
    'frontend.dock.dock_back' => 'Dock back',
    'frontend.dock.output' => 'Output',
    'frontend.dock.docked' => ':count docked',
    'frontend.dock.waiting' => '{1} 1 needs you|[2,*] :count need you',
    'frontend.dock.resize' => 'Resize',
    'frontend.exports.conversation.drop_files' => 'Drop the files here',
    'frontend.exports.conversation.new_messages' => 'New messages',
    'frontend.exports.conversation.to_newest' => 'Newest message',
    'frontend.exports.conversation.too_large' => 'Files too large to send together',
    'frontend.exports.process_mark.exit' => 'Exit :code',
    'frontend.exports.session_mark.empty' => 'Nothing provided',
    'frontend.exports.session_mark.file' => 'Instruction file',
    'frontend.exports.session_mark.hook' => 'Start reply',
    'frontend.form.composer.attach_files' => 'Attach files',
    'frontend.form.composer.cancel_the_reply' => 'Cancel reply',
    'frontend.form.composer.key_found' => 'This looks like a key. Save it as a secret or remove it.',
    'frontend.form.composer.cancel_the_edit' => 'Cancel edit',
    'frontend.form.composer.editing' => 'Editing message',
    'frontend.form.composer.press_escape_again_to' => 'Press Escape again to stop',
    'frontend.form.composer.remove_key' => 'Remove',
    'frontend.form.composer.replying_to' => 'Replying to',
    'frontend.form.composer.save_key' => 'Save',
    'frontend.form.composer_files.remove_the_file' => 'Remove file',
    'frontend.form.refused_message.discard' => 'Discard',
    'frontend.form.refused_message.not_sent' => 'Not sent',
    'frontend.form.refused_message.put_back' => 'Edit',
    'frontend.form.refused_message.try_again' => 'Try again',
    'frontend.list.activity_item.refused' => 'Refused',
    'frontend.list.file_edit.recorded_lines' => 'Recorded lines only',
    'frontend.list.file_edit.loading' => 'Loading',
    'frontend.list.file_edit.load_failed' => 'Not loaded',
    'frontend.list.file_edit.retry' => 'Retry',
    'frontend.list.subagent_call.input' => 'Input',
    'frontend.list.subagent_call.load_failed' => 'Not loaded',
    'frontend.list.subagent_call.loading' => 'Loading',
    'frontend.list.subagent_call.no_output' => 'No output',
    'frontend.list.subagent_call.output' => 'Output',
    'frontend.list.subagent_call.retry' => 'Retry',
    'frontend.list.message.answer_requested' => 'Answer requested',
    'frontend.list.message.edited' => 'Edited',
    'frontend.display.inserted_text.gone' => 'Secret not found',
    'frontend.list.mark_group.steps' => ':count steps',
    'frontend.list.tile_view_switch.grid' => 'Grid',
    'frontend.list.tile_view_switch.list' => 'List',
    'frontend.list.tile_view_switch.view' => 'View',
    'frontend.reader.code_preview.copied' => 'Copied',
    'frontend.reader.code_preview.copy' => 'Copy',
    'frontend.reader.code_preview.language_lines' => ':language · :count lines',
    'frontend.reader.code_preview.lines' => ':count lines',
    'frontend.reader.image_preview.actual_size' => 'Actual size',
    'frontend.reader.image_preview.fit' => 'Fit',
    'frontend.reader.image_preview.pixels' => ':width × :height',
    'frontend.reader.pdf_preview.page' => 'Page :page',
    'frontend.reader.subagent_reader.activity' => 'Activity',
    'frontend.reader.subagent_reader.chat' => 'Chat',
    'frontend.reader.subagent_reader.files' => 'Files',
    'frontend.reader.subagent_reader.no_activity' => 'No activity',
    'frontend.reader.subagent_reader.no_commands' => 'No commands',
    'frontend.reader.subagent_reader.no_files' => 'No files changed',
    'frontend.reader.subagent_reader.no_messages' => 'No messages',
    'frontend.reader.subagent_reader.overview' => 'Overview',
    'frontend.reader.subagent_reader.terminal' => 'Terminal',
    'frontend.agent_menu.add_account' => 'Add an account',
    'frontend.agent_menu.context_and_usage' => 'Context and usage',
    'frontend.agent_menu.effort' => 'Effort',
    'frontend.agent_menu.find' => 'Find a model',
    'frontend.agent_menu.image' => 'Image',
    'frontend.agent_menu.image_of_profile' => 'From the profile',
    'frontend.agent_menu.label' => 'Agent',
    'frontend.agent_menu.no_account' => 'No account',
    'frontend.agent_menu.no_profile' => 'No profile',
    'frontend.agent_menu.none_found' => 'No matching models',
    'frontend.agent_menu.profile' => 'Profile',
    'frontend.list.mark_facts.input' => 'Input',
    'frontend.list.mark_facts.output' => 'Output',
    'frontend.new_chat.placeholder' => 'Start a chat',
    'frontend.new_chat.send' => 'Send',
    'frontend.new_chat.no_account' => 'Add an account to start a chat',
    'frontend.new_chat.start_command' => 'Run in the project folder · Opens chat in terminal',
    'frontend.project_menu.label' => 'Project',
    'frontend.project_menu.find' => 'Find a project',
    'frontend.project_menu.none' => 'No project',
    'frontend.project_menu.none_found' => 'No matching projects',
    'frontend.project_menu.create' => 'Create',
    'frontend.project_menu.create_named' => 'New project named :words',
    'frontend.project_menu.name' => 'Project name',
    'frontend.project_menu.workspace' => 'Workspace',
    'frontend.project_menu.search' => 'Search',
    'frontend.panel.settings.subagents' => 'Subagents',
    'frontend.panel.settings.read_outside' => 'Read outside their folder',

    // ----------[ Author ]----------

    'author.journal_name' => 'Journal',

    // ----------[ Changed File Menu ]----------

    'changed_file_menu.copy_path' => 'Copy path',
    'changed_file_menu.hide_changes' => 'Hide changes',
    'changed_file_menu.show_changes' => 'Show changes',

    // ----------[ Chat Actions ]----------

    'chat_actions.add_to_favorites' => 'Add to Favorites',
    'chat_actions.archive' => 'Archive',
    'chat_actions.delete_line' => 'The chat and its messages are gone for good.',
    'chat_actions.delete_question' => 'Delete this chat?',
    'chat_actions.remove_from_favorites' => 'Remove from Favorites',
    'chat_actions.rename' => 'Rename',
    'chat_actions.unarchive' => 'Unarchive',
    'chat_actions.close_other_tabs' => 'Close other tabs',
    'chat_actions.close_tab' => 'Close tab',
    'chat_actions.pin_tab' => 'Pin tab',
    'chat_actions.unpin_tab' => 'Unpin tab',

    // ----------[ Chat Preference Refused ]----------

    'chat_preference_refused.not_member' => 'You need to join this chat first.',

    // ----------[ Chat Section ]----------

    'chat_section.favorites' => 'Favorites',
    'chat_section.others' => 'Other chats',

    // ----------[ Chat Mark Refused ]----------

    'chat_mark_refused.not_own' => 'You can only delete a Working mark.',
    'chat_mark_refused.occurrence_taken' => 'This mark was already written by something else.',
    'chat_mark_refused.other_chat' => 'You can only mark the chat you are working in.',
    'chat_mark_refused.run_ended' => 'This run has stopped, so it writes no new marks.',
    'chat_mark_refused.system_type' => 'Only the journal writes this kind of mark. Use Working for your own.',
    'chat_mark_refused.unknown_source' => 'This mark does not match the action it names.',

    // ----------[ Chat Start ]----------

    'chat_start.add_account_label' => 'Add an account',
    'chat_start.no_account' => 'Add an account to run an agent',
    'chat_start.send_label' => 'Send',

    // ----------[ Card Value ]----------

    'card_value.waits_for_you' => 'Needs you',

    // ----------[ Command Card ]----------

    'command_card.build' => 'Build',
    'command_card.building' => 'Building',
    'command_card.failed' => 'Failed · Exit :code · :time',
    'command_card.finished' => 'Finished · :time',
    'command_card.label' => 'Command',
    'command_card.numbered_label' => ':type · #:number',
    'command_card.nothing_printed' => 'No output',
    'command_card.output_when_ended' => 'Output available when finished',
    'command_card.passed' => 'Passed · :time',
    'command_card.running' => 'Running · :time',
    'command_card.running_now' => 'Running now: :processes',
    'command_card.server' => 'Server',
    'command_card.stop' => 'Stop',
    'command_card.stopped' => 'Stopped · :time',
    'command_card.stopping' => 'Stopping · :time',
    'command_card.test' => 'Test',
    'command_card.testing' => 'Testing',
    'command_card.wait' => 'Wait',
    'command_card.waiting' => 'Waiting',

    // ----------[ Controllers ]----------

    'controllers.archive_chat.invoke.back_with_notice' => 'Chat archived',
    'controllers.delete_chat.invoke.after_delete' => 'Chat deleted.',
    'controllers.delete_upload.invoke.after_delete' => 'File deleted.',
    'controllers.rename_chat.invoke.back_with_notice' => 'Chat renamed',
    'controllers.share_upload.invoke.back_with_notice' => 'Moved to shared folder',
    'controllers.unarchive_chat.invoke.back_with_notice' => 'Chat unarchived',

    // ----------[ Dock ]----------

    'dock.close_finished_label' => 'Close all',
    'dock.close_label' => 'Close card',
    'dock.from_label' => 'From: :chat',
    'dock.label' => 'Dock',
    'dock.open_label' => 'Open',
    'dock.pin_label' => 'Pin',
    'dock.unpin_label' => 'Unpin',
    'dock.window_label' => 'Undock',

    // ----------[ Dock Form ]----------

    'dock_form.chat_label' => 'Chat',
    'dock_form.label' => 'Dock in chat',
    'dock_form.no_chats' => 'No chats yet',

    // ----------[ Dock Item ]----------

    'dock_item.created_notice' => 'Docked',

    // ----------[ Chat Start Refused ]----------

    'chat_start_refused.without_held_account' => 'The new agent needs a :provider account in the journal: yours is the sign-in on the user\'s own machine. Ask the user to add one on the Accounts page.',
    'chat_start_refused.without_user' => 'Only an agent that works in a chat with a user starts a new chat. Tell the agent you work for that one is needed.',

    // ----------[ Dock Item Refused ]----------

    'dock_item_refused.gone' => 'This cannot be shown in this chat.',
    'dock_item_refused.no_chat' => 'No user reads the chat you work in, so there is nowhere to dock this.',
    'dock_item_refused.no_room' => 'This chat has no room for another card. Close one, or stop keeping one here.',
    'dock_item_refused.not_docked' => 'This is not docked in your chat.',
    'dock_item_refused.pinned' => 'The user keeps this card here. Ask them to close it.',
    'dock_item_refused.waiting' => 'This card waits for the user. It closes when they answer.',

    // ----------[ Domain ]----------

    'domain.description' => 'Talk with your agents in conversations, share files with them and follow their work as it happens.',
    'domain.title' => 'Chat',

    // ----------[ Pin ]----------

    'pin.close_label' => 'Close',
    'pin.copy_link' => 'Copy link',
    'pin.message' => 'Message',
    'pin.open' => 'Open',
    'pin.pin_label' => 'Pin at the top',
    'pin.you' => 'You',

    // ----------[ Pin Form ]----------

    'pin_form.label' => 'Pin a link',
    'pin_form.link_label' => 'Link',
    'pin_form.submit' => 'Pin',
    'pin_form.text_label' => 'Text',
    'pin_form.text_placeholder' => 'Label',

    // ----------[ Pin Refused ]----------

    'pin_refused.full' => 'Agents have six things pinned in this chat already. Close one first: :pinned.',
    'pin_refused.gone' => 'This cannot be pinned in this chat.',
    'pin_refused.no_chat' => 'No user reads the chat you work in, so there is nowhere to pin this.',
    'pin_refused.no_web_address' => 'Fill in a web address, such as https://example.com.',
    'pin_refused.not_pinned' => 'This is not pinned in this chat.',
    'pin_refused.of_another' => 'This is already pinned by someone else, so leave that pin as it is.',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Conversations with agents',
    'empty_notice.title' => 'No chats yet',

    // ----------[ File Actions ]----------

    'file_actions.delete_confirm' => 'Delete this file? It cannot be brought back.',
    'file_actions.download' => 'Download',
    'file_actions.move_to_shared' => 'Move to shared folder',
    'file_actions.open_chat' => 'Open chat',

    // ----------[ File Menu ]----------

    'file_menu.copy_name' => 'Copy name',

    // ----------[ File Preview ]----------

    'file_preview.notice.missing_text' => 'Request another upload',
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

    'files.empty_notice.text' => 'Files shared in chats',
    'files.empty_notice.title' => 'No files yet',
    'files.grid_view' => 'Grid',
    'files.list_view' => 'List',
    'files.reader.shared_folder' => 'Shared folder',
    'files.reader.size' => 'Size',
    'files.reader.uploaded_by' => 'Uploaded by',
    'files.reader.used_in' => 'Used in',
    'files.tile_line' => ':type · :size · :uploader',
    'files.title' => 'Files',
    'files.reader.uploaded' => 'Uploaded',

    // ----------[ Floating Card Menu ]----------

    'floating_card_menu.open_chat' => 'Open chat',

    // ----------[ Has Conversation ]----------

    'has_conversation.conversation_of.composer_placeholder' => 'Write a message',
    'has_conversation.conversation_of.empty_text' => 'No messages yet',
    'has_conversation.conversation_of.send_label' => 'Send',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Start a conversation with an agent',

    // ----------[ Layout Of ]----------

    'layout_of.input_label' => 'Input',
    'layout_of.no_output_text' => 'No output',
    'layout_of.offline_command' => 'journal chat :chat',
    'layout_of.offline_notice' => 'Terminal offline · Run in the project folder to continue:',
    'layout_of.output_label' => 'Output',
    'layout_of.tabs_label' => 'Open chats',

    // ----------[ List ]----------

    'list.others_mark' => 'Not yours',

    // ----------[ Listeners ]----------

    'listeners.mark_tool_use.result_label' => 'Result',

    // ----------[ Mark ]----------

    'mark.compact' => 'Compacted',
    'mark.done' => 'Done',
    'mark.message_sent' => 'Sent a message',
    'mark.panic' => 'Panic: the journal blocks nothing for 10 tool uses',
    'mark.process' => 'Ran a command',
    'mark.detail_label' => 'Looked for',
    'mark.refusal_label' => 'Refused',
    'mark.request' => 'Chat request',
    'mark.restarted' => 'Restarted',
    'mark.start' => 'Started',
    'mark.started_chat' => 'Started a chat',
    'mark.stopped' => 'Stopped',
    'mark.process_gone' => 'Command no longer kept',
    'mark.text' => 'This :type was deleted.',

    // ----------[ Mark Dialog ]----------

    'mark_dialog.dock' => 'Dock',
    'mark_dialog.unavailable' => 'Content unavailable',
    'mark_dialog.unavailable_label' => 'Details',

    // ----------[ Mark Menu ]----------

    'mark_menu.copy' => 'Copy text',

    // ----------[ Mark Preview Filter ]----------

    'mark_preview_filter.command' => 'Command',
    'mark_preview_filter.tool' => 'Tool',

    // ----------[ Mark Summary ]----------

    'mark_summary.preview_label' => 'About',
    'mark_summary.request_refused' => 'Request refused',
    'mark_summary.unknown_tool' => 'Tool request',

    // ----------[ Mcp ]----------

    'mcp.tools.close_dock_item.description' => 'Take a card out of the dock of the chat you work in. A card the user keeps there or that waits for them stays.',
    'mcp.tools.close_dock_item.done' => 'Closed a docked card',
    'mcp.tools.close_dock_item.record.description' => 'The record, such as memory:5.',
    'mcp.tools.create_dock_item.description' => 'Dock a record as a card above the message box of the chat you work in, so the user sees how it is now.',
    'mcp.tools.create_dock_item.done' => 'Docked a card',
    'mcp.tools.create_dock_item.record.description' => 'The record, such as memory:5 or task:12.',
    'mcp.tools.create_pin.description' => 'Pin something that is ready at the top of the chat you work in, as one short line that opens it: a web page, a record or a message. Pinning the same again changes its words and puts it first.',
    'mcp.tools.create_pin.destination.description' => 'What it opens: a web address that starts with https:// or http://, a record such as task:<id>, or a message of this chat as message:<id>.',
    'mcp.tools.create_pin.done' => 'Pinned something',
    'mcp.tools.create_pin.text.description' => 'A few words that say what is there, such as: The new booking page is ready. At most 120 characters.',
    'mcp.tools.create_mark.description' => 'Draws a mark in a chat about what you are doing.',
    'mcp.tools.create_mark.inbox.description' => 'The id of the chat\'s inbox.',
    'mcp.tools.create_mark.subject.description' => 'What it is about, such as a tool or a file.',
    'mcp.tools.create_mark.type.description' => 'What you are doing.',
    'mcp.tools.delete_mark.description' => 'Takes a mark away from its chat.',
    'mcp.tools.delete_mark.mark.description' => 'The id of the mark.',
    'mcp.tools.delete_pin.description' => 'Close a pin at the top of the chat you work in, for everyone in it.',
    'mcp.tools.delete_pin.destination.description' => 'What the pin opens, exactly as it was pinned.',
    'mcp.tools.delete_pin.done' => 'Closed a pin',
    'mcp.tools.start_chat.description' => 'Starts a new chat between your user and a new agent, with your first message in it. Use it when the user asks for one, or for separate work they will follow themselves. You take no part in it: the new agent answers the user.',
    'mcp.tools.start_chat.done' => 'Started a chat',
    'mcp.tools.start_chat.effort.description' => 'How hard the new agent thinks, such as medium; as hard as you when left out.',
    'mcp.tools.start_chat.message.description' => 'What the new agent is to do. It knows only what you write here.',
    'mcp.tools.start_chat.model.description' => 'The model of the new agent; yours when left out.',
    'mcp.tools.start_chat.profile.description' => 'The id of the profile it works by, from profiles_index. Its image gives the programs, and only an agent with a profile reaches the Docker of its project. Its model and effort are used unless you name others.',
    'mcp.tools.start_chat.project.description' => 'The id of the project it works in, from projects_index, or from projects_create with a remote and branch for a project of a Git repository; none when left out.',
    'mcp.tools.start_chat.title.description' => 'The title of the chat, in a few words.',

    // ----------[ Message Delivery ]----------

    'message_delivery.delivered' => 'Delivered',
    'message_delivery.read' => 'Read',
    'message_delivery.replied' => 'Replied',
    'message_delivery.waiting' => 'Waiting for the agent',

    // ----------[ Message Menu ]----------

    'message_menu.copy_message' => 'Copy message',
    'message_menu.automate' => 'When this is said…',
    'message_menu.delete_line' => 'The agent may already have read this',
    'message_menu.delete_question' => 'Delete this message?',
    'message_menu.edit' => 'Edit',
    'message_menu.quote' => 'Quote',
    'message_menu.react' => 'React',
    'message_menu.reply' => 'Reply',

    // ----------[ Navigation ]----------

    'navigation.label.chats' => 'Chats',
    'navigation.label.files' => 'Files',

    // ----------[ Pages ]----------

    'pages.activity.empty_notice.text' => 'Agent tool activity',
    'pages.activity.empty_notice.title' => 'No activity yet',
    'pages.activity.label' => 'Activity',
    'pages.file_edits.empty_notice.text' => 'Files changed by the agent',
    'pages.file_edits.empty_notice.title' => 'No file edits yet',
    'pages.file_edits.label' => 'File edits',
    'pages.new.title' => 'New chat',
    'pages.processes.empty_notice.text' => 'Tests, builds and servers of the agents',
    'pages.processes.empty_notice.title' => 'No processes yet',
    'pages.processes.label' => 'Processes',
    'pages.process.no_longer_kept' => 'Output no longer kept',
    'pages.subagents.did.failed' => 'Failed',
    'pages.subagents.did.named' => ':label: :detail',
    'pages.subagents.did.read' => '{1} Read :name|[2,*] Read :count files',
    'pages.subagents.did.refused' => 'Refused',
    'pages.subagents.did.write' => '{1} Changed :name|[2,*] Changed :count files',
    'pages.subagents.empty_notice.text' => 'Agents in this chat',
    'pages.subagents.empty_notice.title' => 'No agents yet',
    'pages.subagents.interrupted_reason' => 'Parent session ended · No report',
    'pages.subagents.label' => 'Agents',
    'pages.subagents.needs_you' => 'Needs you',
    'pages.subagents.now.journal' => 'Uses the journal',
    'pages.subagents.now.other' => 'Uses a tool',
    'pages.subagents.now.read' => 'Reads files',
    'pages.subagents.now.shell' => 'Runs a command',
    'pages.subagents.now.skill' => 'Reads a skill',
    'pages.subagents.now.subagent' => 'Starts an agent',
    'pages.subagents.now.write' => 'Changes files',
    'pages.subagents.numbered' => 'Agent :number',
    'pages.subagents.started_by' => 'Started by :parent',
    'pages.subagents.stop' => 'Stop',
    'pages.terminal.empty_notice.text' => 'Agent commands and output',
    'pages.terminal.empty_notice.title' => 'No commands yet',
    'pages.terminal.label' => 'Terminal',

    // ----------[ Message Request ]----------

    'message_request.file_too_large' => 'A file can be 20 MB at most.',
    'message_request.too_many_files' => 'A message takes 10 files at most.',

    // ----------[ Panel Of ]----------

    'panel_of.label' => 'Panels',

    // ----------[ Process Outcome ]----------

    'process_outcome.failed' => 'Failed',
    'process_outcome.finished' => 'Finished',
    'process_outcome.queued' => 'Queued',
    'process_outcome.running' => 'Running',
    'process_outcome.starting' => 'Starting',
    'process_outcome.stopped' => 'Stopped',
    'process_outcome.stopping' => 'Stopping',
    'process_outcome.success' => 'Passed',

    // ----------[ Search Mark ]----------

    'search_mark.journal' => 'in the journal',
    'search_mark.record' => 'in :record',
    'search_mark.record_unknown' => 'in a record',
    'search_mark.type' => 'in :type',

    // ----------[ Settings ]----------

    'settings.steps_kept.label' => 'Steps kept in chats',
    'settings.steps_kept.description' => 'The newest steps of agents in all chats together. Older ones are deleted; messages and cards always stay.',
    'settings.steps_kept.unit' => 'steps',
    'settings.closed_command_cards_kept.label' => 'Closed command cards kept',
    'settings.closed_command_cards_kept.description' => 'The newest closed cards of commands in all chats together. Older ones are deleted.',
    'settings.closed_command_cards_kept.unit' => 'cards',

    // ----------[ Stop ]----------

    'stop.label' => 'Stop',

    // ----------[ Terminal Command Menu ]----------

    'terminal_command_menu.collapse' => 'Collapse',
    'terminal_command_menu.copy_command' => 'Copy command',
    'terminal_command_menu.expand' => 'Expand',

    // ----------[ Title ]----------

    'title' => 'Chats',

    // ----------[ Tool Label ]----------

    'tool_label.journal' => 'Used the journal',
    'tool_label.named' => 'Used :tool_name',
    'tool_label.results' => '{0} 0 results|{1} 1 result|[2,*] :count results',
    'tool_label.search' => 'Searched the journal',

    // ----------[ Subagent Message ]----------

    'subagent_message.files' => ':count file changed|:count files changed',

    // ----------[ Toolbar ]----------

    'toolbar.menu_subject' => 'this chat',

    // ----------[ Choices ]----------

    'choices.found' => 'Chats',
    'choices.needs_you' => 'Needs you',
    'choices.open' => 'Open chats',
    'choices.recent' => 'Recent',

    // ----------[ Unnamed ]----------

    'unnamed' => 'New chat',

    // ----------[ Record Name ]----------

    'record_name' => 'the chat',

    // ----------[ Working Time ]----------

    'working_time.hours' => ':hours h :minutes min',
    'working_time.minutes' => '{0} under a minute|[1,*] :count min',

    // ----------[ Settings Card ]----------

    'settings_card.empty.text' => 'Settings of this chat',
    'settings_card.empty.title' => 'No settings',
    'settings_card.label' => 'Chat settings',
];
