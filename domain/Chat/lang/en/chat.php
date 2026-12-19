<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Talk with your agents in conversations, share files with them and follow their work as it happens.',
    'domain.title' => 'Chat',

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

    // ----------[ Agent Chat ]----------

    'agent_chat.open_chat' => 'Open chat',
    'agent_chat.show_activity' => 'Show activity',
    'agent_chat.show_terminal' => 'Show terminal',

    // ----------[ Toolbar ]----------

    'toolbar.label' => 'This chat',
    'toolbar.menu_subject' => 'this chat',

    // ----------[ Author ]----------

    'author.journal_name' => 'Journal',

    // ----------[ Changed File Menu ]----------

    'changed_file_menu.copy_path' => 'Copy path',
    'changed_file_menu.show_all' => 'Show all :length lines',
    'changed_file_menu.show_fewer' => 'Show fewer lines',

    // ----------[ Command Card ]----------

    'command_card.label' => 'Command',
    'command_card.nothing_printed' => 'No output yet.',
    'command_card.output_when_ended' => 'Output appears when the command finishes.',
    'command_card.stop' => 'Stop',

    // ----------[ Controllers ]----------

    'controllers.share_upload.invoke.back_with_notice' => 'Moved to the shared folder.',
    'controllers.delete_upload.invoke.after_delete' => 'File deleted.',

    // ----------[ Dock ]----------

    'dock.close_label' => 'Close',
    'dock.fold_label' => 'Collapse dock',
    'dock.from_label' => 'From: :chat',
    'dock.label' => 'Dock',
    'dock.open_label' => 'Open',
    'dock.pin_label' => 'Pin',
    'dock.unfold_label' => 'Expand dock',
    'dock.unpin_label' => 'Unpin',

    // ----------[ Dock Form ]----------

    'dock_form.chat_label' => 'Chat',
    'dock_form.label' => 'Dock in chat',
    'dock_form.no_chats' => 'You have no chats yet.',

    // ----------[ Dock Item ]----------

    'dock_item.created_notice' => 'Shown in the chat.',

    // ----------[ Chat Mark Refused ]----------

    'chat_mark_refused.other_chat' => 'You can only mark the chat you are working in.',
    'chat_mark_refused.system_type' => 'Only the journal writes this kind of mark. Use Working for your own.',
    'chat_mark_refused.not_own' => 'You can only delete a Working mark.',
    'chat_mark_refused.occurrence_taken' => 'This mark was already written by something else.',
    'chat_mark_refused.run_ended' => 'This run has stopped, so it writes no new marks.',
    'chat_mark_refused.unknown_source' => 'This mark does not match the action it names.',

    // ----------[ Dock Item Refused ]----------

    'dock_item_refused.gone' => 'This cannot be shown in this chat.',
    'dock_item_refused.no_chat' => 'You are not working in a chat, so there is nowhere to dock this.',
    'dock_item_refused.no_room' => 'This chat has no room for another card. Close or unpin one.',
    'dock_item_refused.not_docked' => 'This is not docked in your chat.',
    'dock_item_refused.pinned' => 'This card is pinned. Ask the user to close it.',
    'dock_item_refused.waiting' => 'This card waits for the user. It closes when they answer.',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A chat is a conversation with an agent.',
    'empty_notice.title' => 'No chats yet',

    // ----------[ File Actions ]----------

    'file_actions.download' => 'Download',
    'file_actions.move_to_shared' => 'Move to shared folder',
    'file_actions.open_chat' => 'Open chat',
    'file_actions.delete_confirm' => 'Delete this file? It cannot be brought back.',

    // ----------[ File Menu ]----------

    'file_menu.copy_name' => 'Copy name',

    // ----------[ Files ]----------

    'files.empty_notice.text' => 'Files shared in a chat appear here.',
    'files.empty_notice.title' => 'No files yet',
    'files.reader.shared_folder' => 'Shared folder',
    'files.reader.size' => 'Size',
    'files.reader.uploaded_at_format' => 'D MMMM, HH:mm',
    'files.reader.uploaded_by' => 'Uploaded by',
    'files.reader.uploaded_by_value' => ':name · :time',
    'files.reader.used_in' => 'Used in',
    'files.tile_line' => ':type · :size · :uploader',
    'files.title' => 'Files',

    // ----------[ Floating Card Menu ]----------

    'floating_card_menu.open_chat' => 'Open chat',

    // ----------[ Frontend ]----------

    'frontend.dialog.mark.close' => 'Close',
    'frontend.dialog.mark.reading' => 'Loading',
    'frontend.display.activity_panel.one_line_each' => 'One line each',
    'frontend.exports.process_mark.exit' => 'Exit :code',
    'frontend.exports.session_mark.empty' => 'Nothing was given.',
    'frontend.exports.session_mark.file' => 'Instruction file',
    'frontend.exports.session_mark.hook' => 'Start reply',
    'frontend.display.activity_panel.show' => 'Show',
    'frontend.display.activity_panel.with_input_and_output' => 'With input and output',
    'frontend.display.file_edit_panel.5_lines_a_change' => 'Up to 5 lines per change',
    'frontend.display.file_edit_panel.cards' => 'Cards',
    'frontend.display.file_edit_panel.every_line' => 'Every line',
    'frontend.display.file_edit_panel.flush' => 'Plain',
    'frontend.display.file_edit_panel.lines' => 'Lines',
    'frontend.display.file_edit_panel.show_as' => 'Show as',
    'frontend.display.terminal_line.refused' => 'refused',
    'frontend.display.terminal_panel.one_line_each' => 'One line each',
    'frontend.display.terminal_panel.show' => 'Show',
    'frontend.display.terminal_panel.with_output' => 'With output',
    'frontend.dock.dock_back' => 'Dock back',
    'frontend.dock.resize' => 'Resize',
    'frontend.dock.undock' => 'Undock',
    'frontend.form.composer.attach_files' => 'Attach files',
    'frontend.form.composer.cancel_the_reply' => 'Cancel reply',
    'frontend.form.composer.press_escape_again_to' => 'Press Escape again to stop',
    'frontend.form.composer.replying_to' => 'Replying to',
    'frontend.form.composer_files.remove_the_file' => 'Remove file',
    'frontend.form.refused_message.discard' => 'Discard',
    'frontend.form.refused_message.not_sent' => 'Not sent',
    'frontend.form.refused_message.put_back' => 'Edit',
    'frontend.form.refused_message.try_again' => 'Try again',
    'frontend.list.activity_item.refused' => 'Refused',
    'frontend.list.mark_group.steps' => ':count steps',

    // ----------[ Has Conversation ]----------

    'has_conversation.conversation_of.composer_placeholder' => 'Write a message',
    'has_conversation.conversation_of.empty_text' => 'No messages yet. Write the first one below.',
    'has_conversation.conversation_of.send_label' => 'Send',

    // ----------[ Layout Of ]----------

    'layout_of.input_label' => 'Input',
    'layout_of.new_chat_label' => 'New chat',
    'layout_of.no_output_text' => 'No output yet.',
    'layout_of.output_label' => 'Output',
    'layout_of.tabs_label' => 'Open chats',

    // ----------[ Listeners ]----------

    'listeners.mark_tool_use.result_label' => 'Result',

    // ----------[ Mark ]----------

    'mark.refusal_label' => 'Refused',
    'mark.text' => 'This :type was deleted.',
    'mark.compact' => 'Compacted',
    'mark.done' => 'Done',
    'mark.process' => 'Ran a command',
    'mark.request' => 'Chat request',
    'mark.start' => 'Started',
    'mark.stopped' => 'Stopped',

    // ----------[ Mark Dialog ]----------

    'mark_dialog.unavailable' => 'This content cannot be shown.',
    'mark_dialog.unavailable_label' => 'Details',

    // ----------[ Process Outcome ]----------

    'process_outcome.failed' => 'Failed',
    'process_outcome.finished' => 'Finished',
    'process_outcome.running' => 'Running',
    'process_outcome.stopped' => 'Stopped',
    'process_outcome.success' => 'Success',

    // ----------[ Mark Menu ]----------

    'mark_menu.copy' => 'Copy text',

    // ----------[ Mcp ]----------

    'mcp.tools.close_dock_item.description' => 'Take a card out of the dock of the chat you work in. A card the user pinned or that waits for them stays.',
    'mcp.tools.close_dock_item.record.description' => 'The record, such as memory:5.',
    'mcp.tools.create_dock_item.description' => 'Dock a record as a card above the message box of the chat you work in, so the user sees how it is now.',
    'mcp.tools.create_dock_item.record.description' => 'The record, such as memory:5 or task:12.',
    'mcp.tools.create_mark.description' => 'Draws a mark in a chat about what you are doing.',
    'mcp.tools.create_mark.inbox.description' => 'The id of the chat\'s inbox.',
    'mcp.tools.create_mark.subject.description' => 'What it is about, such as a tool or a file.',
    'mcp.tools.create_mark.type.description' => 'What you are doing.',
    'mcp.tools.delete_mark.description' => 'Takes a mark away from its chat.',
    'mcp.tools.delete_mark.mark.description' => 'The id of the mark.',

    // ----------[ Message Delivery ]----------

    'message_delivery.delivered' => 'Delivered',
    'message_delivery.read' => 'Read',
    'message_delivery.replied' => 'Replied',
    'message_delivery.waiting' => 'Waiting for the agent',

    // ----------[ Message Menu ]----------

    'message_menu.copy_message' => 'Copy message',
    'message_menu.quote' => 'Quote',
    'message_menu.react' => 'React',
    'message_menu.reply' => 'Reply',

    // ----------[ Navigation ]----------

    'navigation.label.chats' => 'Chats',
    'navigation.label.files' => 'Files',

    // ----------[ Pages ]----------

    'pages.activity.empty_notice.text' => 'Journal tools the agent uses appear here, with their input and output.',
    'pages.activity.empty_notice.title' => 'No activity yet',
    'pages.activity.label' => 'Activity',
    'pages.file_edits.empty_notice.text' => 'Each file the agent changes shows here with the lines it added and removed.',
    'pages.file_edits.empty_notice.title' => 'No file edits yet',
    'pages.file_edits.label' => 'File edits',
    'pages.new.form_of.add_account_label' => 'Add an account',
    'pages.new.form_of.add_account_line' => 'Sign in to another driver',
    'pages.new.form_of.agent_label' => 'Agent',
    'pages.new.form_of.busy_folder_note' => 'Another agent is working here',
    'pages.new.form_of.copy_unavailable_note' => 'Only for a project with Git',
    'pages.new.form_of.effort_label' => 'Effort',
    'pages.new.form_of.folder_label' => 'Workspace',
    'pages.new.form_of.model_label' => 'Model',
    'pages.new.form_of.name_label' => 'Name',
    'pages.new.form_of.name_placeholder' => 'New chat',
    'pages.new.form_of.no_account_text' => 'Add an account first to run an agent.',
    'pages.new.form_of.no_profile_label' => 'No profile',
    'pages.new.form_of.no_project_label' => 'No project',
    'pages.new.form_of.other_ways_label' => 'or',
    'pages.new.form_of.no_project_line' => 'Start without project files',
    'pages.new.form_of.profile_label' => 'Profile',
    'pages.new.form_of.project_folder' => 'Project folder',
    'pages.new.form_of.project_folder_line' => 'Work directly in the project\'s files',
    'pages.new.form_of.project_label' => 'Project',
    'pages.new.form_of.separate_copy' => 'Separate copy',
    'pages.new.form_of.separate_copy_line' => 'Work in a copy on its own branch',
    'pages.new.form_of.start_command_line' => 'This project is on your machine. Run this in a terminal to start the chat there:',
    'pages.new.form_of.start_label' => 'Start chat',
    'pages.new.form_of.title' => 'New chat',
    'pages.new.title' => 'New chat',
    'pages.subagents.empty_notice.text' => 'Agents started in this chat appear here.',
    'pages.subagents.empty_notice.title' => 'No subagents yet',
    'pages.subagents.label' => 'Subagents',
    'pages.terminal.empty_notice.text' => 'Commands the agent runs appear here with their output.',
    'pages.terminal.empty_notice.title' => 'No commands yet',
    'pages.terminal.label' => 'Terminal',

    // ----------[ New Chat Name ]----------

    'new_chat_name.taken' => 'You already have a chat named :name.',

    // ----------[ Panel Of ]----------

    'panel_of.label' => 'Panels',

    // ----------[ Scripting ]----------

    'scripting.chat_page_input.inbox_id' => 'The id of the chat to open, such as event.inboxId.',

    // ----------[ Stop ]----------

    'stop.label' => 'Stop',

    // ----------[ Terminal Command Menu ]----------

    'terminal_command_menu.collapse' => 'Collapse',
    'terminal_command_menu.copy_command' => 'Copy command',
    'terminal_command_menu.expand' => 'Expand',

    // ----------[ Title ]----------

    'title' => 'Chats',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Start a conversation with an agent.',

    // ----------[ Mark Preview Filter ]----------

    'mark_preview_filter.command' => 'Command',
    'mark_preview_filter.tool' => 'Tool',

    // ----------[ Mark Summary ]----------

    'mark_summary.preview_label' => 'About',
    'mark_summary.request_refused' => 'Request refused',
    'mark_summary.unknown_tool' => 'Tool request',

    // ----------[ Tool Label ]----------

    'tool_label.journal' => 'Used the journal',
    'tool_label.named' => 'Used :tool_name',
    'tool_label.results' => '{0} 0 results|{1} 1 result|[2,*] :count results',
    'tool_label.search' => 'Searched the journal',

    // ----------[ Action Marks ]----------

    'action_marks.request' => ':subject request',
    'action_marks.journal' => 'Journal request',
    'action_marks.process' => 'Process',

    // ----------[ Chat Start ]----------

    'chat_start.add_account_label' => 'Add an account',
    'chat_start.no_account' => 'Add an account first to run an agent.',
    'chat_start.send_label' => 'Send',
];
