<?php

declare(strict_types=1);

return [
    // ----------[ Floating Card Menu ]----------

    'floating_card_menu.open_chat' => 'Open source chat',

    // ----------[ Window Operation ]----------

    'window_operation.dock_back' => 'Dock back',
    'window_operation.expand' => 'Expand',
    'window_operation.fold' => 'Fold',
    'window_operation.move' => 'Move',
    'window_operation.resize' => 'Resize',
    'window_operation.undock' => 'Undock',

    // ----------[ Dock ]----------

    'dock.from_label' => 'From: :chat',
    'dock.close_label' => 'Close',
    'dock.fold_label' => 'Fold the dock',
    'dock.label' => 'Dock',
    'dock.open_label' => 'Open',
    'dock.pin_label' => 'Pin',
    'dock.unfold_label' => 'Unfold the dock',
    'dock.unpin_label' => 'Unpin',

    // ----------[ Frontend ]----------

    'frontend.dock.dock_back' => 'Dock back',
    'frontend.dock.resize' => 'Resize',
    'frontend.dock.undock' => 'Undock',
    'frontend.display.activity_panel.one_line_each' => 'One line each',
    'frontend.display.activity_panel.with_input_and_output' => 'With input and output',
    'frontend.display.file_edit_panel.5_lines_a_change' => '5 lines a change',
    'frontend.display.file_edit_panel.cards' => 'Cards',
    'frontend.display.file_edit_panel.every_line' => 'Every line',
    'frontend.display.file_edit_panel.flush' => 'Flush',
    'frontend.display.file_edit_panel.show_as' => 'Show as',
    'frontend.display.terminal_line.refused' => 'refused',
    'frontend.display.terminal_panel.one_line_each' => 'One line each',
    'frontend.display.terminal_panel.with_output' => 'With output',
    'frontend.form.composer.add_a_message_to' => 'Add a message to send your files',
    'frontend.form.composer.attach_files' => 'Attach files',
    'frontend.form.composer.cancel_the_reply' => 'Cancel the reply',
    'frontend.form.composer.press_escape_again_to' => 'Press Escape again to stop',
    'frontend.form.composer.replying_to' => 'Replying to',
    'frontend.form.composer_files.remove_the_file' => 'Remove the file',
    'frontend.list.shell_segments.exit' => ':time · exit :exit_code',

    // ----------[ Command Card ]----------

    'command_card.label' => 'Command',
    'command_card.nothing_printed' => 'Nothing printed yet.',
    'command_card.output_when_ended' => 'You see the output when it has ended.',
    'command_card.status.finished' => 'Ended',
    'command_card.status.running' => 'Runs',
    'command_card.status.stopped' => 'Stopped',
    'command_card.stop' => 'Stop',

    // ----------[ Dock Item Refused ]----------

    'dock_item_refused.no_chat' => 'You are not working in a chat, so there is nowhere to dock this.',
    'dock_item_refused.not_docked' => 'This is not docked in your chat.',
    'dock_item_refused.gone' => 'This cannot be shown in this chat.',
    'dock_item_refused.no_room' => 'This chat has no room for another card. Close or unpin one.',
    'dock_item_refused.pinned' => 'This card is pinned. Ask the user to close it.',
    'dock_item_refused.waiting' => 'This card waits for the user. It closes when they answer.',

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

    // ----------[ Dock Form ]----------

    'dock_form.chat_label' => 'Chat',
    'dock_form.label' => 'Dock in chat',
    'dock_form.no_chats' => 'You have no chats yet.',

    // ----------[ Dock Item ]----------

    'dock_item.created_notice' => 'Docked in :chat.',

    // ----------[ Actions ]----------

    'actions.label' => 'New chat',

    // ----------[ Agent Bar ]----------

    'agent_bar.effort_label' => 'Effort',
    'agent_bar.menu_label' => 'Agent menu',
    'agent_bar.model_label' => 'Model',
    'agent_bar.open_agent_label' => 'Open the agent',
    'agent_bar.stopping_label' => 'Stopping',
    'agent_bar.thinking_label' => 'Thinking',
    'agent_bar.waiting_label' => 'Waiting',
    'agent_bar.working_label' => 'Working',

    // ----------[ Author ]----------

    'author.journal_name' => 'Journal',

    // ----------[ Controllers ]----------

    'controllers.share_upload.invoke.back_with_notice' => 'Moved to the shared folder.',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A chat is a conversation with an agent.',
    'empty_notice.title' => 'No chats yet',

    // ----------[ Files ]----------

    'files.actions_of.label' => 'Move to shared',
    'files.empty_notice.text' => 'A file you give in a chat shows here.',
    'files.empty_notice.title' => 'No files yet',
    'files.location' => 'Given in a chat',
    'files.title' => 'Files',

    // ----------[ Has Conversation ]----------

    'has_conversation.conversation_of.composer_placeholder' => 'Write a message',
    'has_conversation.conversation_of.empty_text' => 'No messages yet. Write the first one below.',
    'has_conversation.conversation_of.mark_segments_label' => 'Each part and how long it ran',
    'has_conversation.conversation_of.mark_when_label' => 'When',
    'has_conversation.conversation_of.send_label' => 'Send',

    // ----------[ Layout Of ]----------

    'layout_of.input_label' => 'Input',
    'layout_of.list_label' => 'All chats',
    'layout_of.new_chat_label' => 'New chat',
    'layout_of.no_output_text' => 'No output yet.',
    'layout_of.output_label' => 'Output',
    'layout_of.tabs_label' => 'Open chats',

    // ----------[ Listeners ]----------

    'listeners.mark_tool_use.detail_label' => 'About',
    'listeners.mark_tool_use.result_label' => 'Result',
    'listeners.write_question_answer.message_of' => 'My answer to question :number: :answer',

    // ----------[ Mark ]----------

    'mark.refusal_label' => 'Refused',
    'mark.text' => 'This :type was deleted.',

    // ----------[ Navigation ]----------

    'navigation.label.chats' => 'Chats',
    'navigation.label.files' => 'Files',

    // ----------[ Pages ]----------

    'pages.activity.empty_notice.text' => 'Each tool of the journal the agent uses shows here, with what it was given and what it gave back.',
    'pages.activity.empty_notice.title' => 'No journal tools used yet',
    'pages.activity.label' => 'Activity',
    'pages.file_edits.empty_notice.text' => 'Each file the agent changes shows here with the lines it added and removed.',
    'pages.file_edits.empty_notice.title' => 'No files changed yet',
    'pages.file_edits.label' => 'File edits',
    'pages.new.form_of.add_account_label' => 'Add an account',
    'pages.new.form_of.agent_label' => 'Agent',
    'pages.new.form_of.effort_label' => 'Effort',
    'pages.new.form_of.model_label' => 'Model',
    'pages.new.form_of.name_label' => 'Name',
    'pages.new.form_of.name_placeholder' => 'New chat',
    'pages.new.form_of.no_account_text' => 'Add an account first, so an agent has something to run on.',
    'pages.new.form_of.no_profile_label' => 'No profile',
    'pages.new.form_of.no_project_label' => 'No project',
    'pages.new.form_of.profile_label' => 'Profile',
    'pages.new.form_of.busy_folder_note' => 'Another agent works in this project folder now, so this agent gets a separate copy on a branch of its own.',
    'pages.new.form_of.folder_label' => 'Works in',
    'pages.new.form_of.project_folder' => 'Project folder',
    'pages.new.form_of.separate_copy' => 'Separate copy',
    'pages.new.form_of.project_label' => 'Project',
    'pages.new.form_of.start_label' => 'Start chat',
    'pages.new.form_of.title' => 'New chat',
    'pages.new.title' => 'New chat',
    'pages.script.label' => 'Chat',
    'pages.script_start.label' => 'Chat',
    'pages.subagents.empty_notice.text' => 'A subagent the agent starts for a side job shows here with its brief and its answer.',
    'pages.subagents.empty_notice.title' => 'No subagents started yet',
    'pages.subagents.label' => 'Subagents',
    'pages.terminal.empty_notice.text' => 'Each command the agent runs in its shell shows here with what it printed.',
    'pages.terminal.empty_notice.title' => 'No commands run yet',
    'pages.terminal.label' => 'Terminal',

    // ----------[ Panel Of ]----------

    'panel_of.label' => 'Beside the chat',

    // ----------[ Script Editor Profile ]----------

    'script_editor_profile.brief' => "You help the user write one script of the journal. The line above each message names it.\n\nRead it first with scripts_read. Change only its working copy, with scripts_update, and put right every problem\nthat comes back. Then test it with script_test_runs_create on made-up cases: one for each thing it must do, and\none where it must do nothing. Say in a few words what you changed and what the test showed.\n\nThe script that runs does not change. The user saves it. To the user, call your text the\nscript, never the working copy or a revision.",
    'script_editor_profile.values.name' => 'Script editor',

    // ----------[ Script Start ]----------

    'script_start.add_account_label' => 'Add an account',
    'script_start.no_account' => 'Add an account first, so an agent has something to run on.',
    'script_start.placeholder' => 'What must this script do?',
    'script_start.purpose' => 'Say what this script must do. An agent writes it and tests it. Nothing runs until you save it.',
    'script_start.send_label' => 'Send',
    'script_start.title' => 'Write it together',

    // ----------[ Stop ]----------

    'stop.label' => 'Stop',

    // ----------[ Title ]----------

    'title' => 'Chats',

    // ----------[ Changed File Menu ]----------

    'changed_file_menu.copy_path' => 'Copy path',
    'changed_file_menu.show_all' => 'Show all :length lines',
    'changed_file_menu.show_fewer' => 'Show fewer lines',

    // ----------[ File Menu ]----------

    'file_menu.download' => 'Download',

    // ----------[ Mark Menu ]----------

    'mark_menu.copy' => 'Copy mark text',

    // ----------[ Message Menu ]----------

    'message_menu.copy' => 'Copy',
    'message_menu.copy_message' => 'Copy message',
    'message_menu.quote' => 'Quote',
    'message_menu.react' => 'React',
    'message_menu.reply' => 'Reply',

    // ----------[ Terminal Command Menu ]----------

    'terminal_command_menu.collapse' => 'Collapse',
    'terminal_command_menu.copy_command' => 'Copy command',
    'terminal_command_menu.expand' => 'Expand',
];
