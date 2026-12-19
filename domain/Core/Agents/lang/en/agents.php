<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'The agents that work for you, each with its own name, memory and work.',
    'domain.title' => 'Agents',

    // ----------[ Scripting ]----------

    'scripting.session_values.event' => 'The name the driver gives the hook.',
    'scripting.prompt_values.event' => 'The name the driver gives the hook.',
    'scripting.prompt_values.prompt' => 'The text the user sent.',
    'scripting.tool_values.event' => 'The name the driver gives the hook.',
    'scripting.tool_values.tool' => 'The name of the tool, such as Bash.',
    'scripting.tool_values.command' => 'The shell command the tool runs; empty when it runs none.',
    'scripting.stop_values.event' => 'The name the driver gives the hook.',
    'scripting.stop_values.changed_files' => 'The files the agent changed in this run, relative to its folder.',
    'scripting.stop_values.closing_words' => 'The last thing the agent wrote before it wanted to stop.',
    'scripting.stop_values.is_after_refused_stop' => 'Whether a stop was refused just before.',

    // ----------[ Account ]----------

    'account.agents' => 'Agents on this account',
    'account.connected' => 'Connected',
    'account.consequence_of' => 'Its agents will keep using :label.',
    'account.consequence_of.get_or_else' => 'Its agents wait until you connect another :label account.',
    'account.held' => 'Stored in the journal',
    'account.local' => 'On your own machine',
    'account.used_this_week' => 'Used this week',
    'account.used_tokens' => '{0} No tokens yet|{1} 1 token|[2,*] :count tokens',
    'account.login' => 'Login',
    'account.name_label' => 'Name',
    'account.name_placeholder' => 'Work account',
    'account.no_agents' => 'No agents use this account yet.',
    'account.rename' => 'Rename',
    'account.renamed' => 'Account renamed.',
    'account.once_removed' => 'After removal',
    'account.program' => 'Driver',
    'account.removal_of.with_confirm' => 'Remove :label from the journal?',
    'account.remove' => 'Remove',
    'account.removed' => 'Account removed.',
    'account.show_agents' => 'Show agents',

    // ----------[ Account Form ]----------

    'account_form.fields.label.account' => 'Account',
    'account_form.fields.label.effort' => 'Effort',
    'account_form.fields.label.model' => 'Model',
    'account_form.label' => 'Change driver',

    // ----------[ Accounts ]----------

    'accounts.empty_notice.text' => 'Connect an account so your agents can start.',
    'accounts.empty_notice.title' => 'No accounts yet',
    'accounts.title' => 'Accounts',
    'accounts.way_line' => 'Sign in with a Claude or Codex account.',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this agent?',
    'actions.deleted' => 'Agent deleted.',
    'actions.open' => 'Open agent',
    'actions.go_offline' => 'Go offline',
    'actions.go_offline_question' => 'Take :name offline? What it runs now stops.',
    'actions.gone_offline' => 'Agent offline.',
    'actions.force_delete' => 'Delete anyway',
    'actions.delete_busy_question' => 'Delete :name anyway? :reason',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open agent',

    // ----------[ Add Account Dialog ]----------

    'add_account_dialog.header_actions.label' => 'Add account',
    'add_account_dialog.of_providers.back_label' => 'Back',
    'add_account_dialog.of_providers.choose_hint' => 'Choose a way to sign in to continue.',
    'add_account_dialog.of_providers.code_hint' => 'The sign-in page shows it once you have signed in.',
    'add_account_dialog.of_providers.code_label' => 'Code',
    'add_account_dialog.of_providers.connect_label' => 'Connect',
    'add_account_dialog.of_providers.connected_title' => 'Connected',
    'add_account_dialog.of_providers.continue_label' => 'Continue',
    'add_account_dialog.of_providers.device_code_text' => 'Enter this code there',
    'add_account_dialog.of_providers.done_label' => 'Done',
    'add_account_dialog.of_providers.failed_title' => 'Sign-in failed',
    'add_account_dialog.of_providers.method_label' => 'How to sign in',
    'add_account_dialog.of_providers.open_link_label' => 'Open sign-in page',
    'add_account_dialog.of_providers.provider_label' => 'Provider',
    'add_account_dialog.of_providers.send_code_label' => 'Send code',
    'add_account_dialog.of_providers.starting_text' => 'Starting the sign-in…',
    'add_account_dialog.of_providers.title' => 'Add an account',
    'add_account_dialog.of_providers.try_again_label' => 'Try again',
    'add_account_dialog.of_providers.waiting_text' => 'Waiting for the sign-in to finish…',
    'add_account_dialog.sign_in_again_action.label' => 'Sign in again',
    'add_account_dialog.of_providers.sign_in_step_title' => 'Sign in',
    'add_account_dialog.of_providers.sign_in_step_line' => 'The sign-in page opened in a new tab. Open it again if you closed it.',
    'add_account_dialog.of_providers.code_step_title' => 'Paste the code',
    'add_account_dialog.of_providers.opening_text' => 'Opening the sign-in page…',
    'add_account_dialog.of_providers.connecting_text' => 'Connecting your account…',
    'add_account_dialog.of_providers.name_label' => 'Name',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Agents work for you in the journal. Each keeps its own name, memories and work.',
    'empty_notice.title' => 'No agents yet',

    // ----------[ From Agent ]----------

    'from_agent.with_meta' => 'Agent :number',

    // ----------[ Landing ]----------

    'landing.agent_count' => '{0} No agents|{1} 1 agent|[2,*] :count agents',

    // ----------[ Mcp ]----------

    'mcp.tools.create.account.description' => 'The id of the account the agent runs on.',
    'mcp.tools.create.description' => 'Makes an existing actor an agent, with a name and the next agent number.',
    'mcp.tools.create.driver.description' => 'The driver the agent runs on.',
    'mcp.tools.create.effort.description' => 'The effort the agent runs at, one its driver\'s program offers.',
    'mcp.tools.create.model.description' => 'The model the agent runs, one its driver\'s program offers.',
    'mcp.tools.create.name.description' => 'The agent\'s name.',
    'mcp.tools.create.participant.description' => 'The id of the actor that becomes the agent.',
    'mcp.tools.delete.agent.description' => 'The number of the agent.',
    'mcp.tools.delete.description' => 'Deletes an agent; its actor stays.',
    'mcp.tools.start_wait.answer' => 'You are waiting for this command. End your turn when you have nothing else to do: you are told when it ends.',
    'mcp.tools.start_wait.command.description' => 'The command as you wrote it, such as nohup npm test; its redirections may be left out.',
    'mcp.tools.start_wait.description' => 'Says you wait for a command you started detached in the shell, such as nohup npm test > /tmp/test.log 2>&1 &, so you may end your turn while you hold a started task. The journal wakes you when the command ends. Start it with the shell, not as a background task of your own driver.',
    'mcp.tools.start_wait.title.description' => 'A few words on what it does, such as the test suite.',
    'mcp.tools.update.agent.description' => 'The number of the agent.',
    'mcp.tools.update.description' => 'Changes an agent\'s name.',
    'mcp.tools.update.name.description' => 'The agent\'s new name.',
    'mcp.tools.index.description' => 'Lists the agents a page at a time, newest first, with their number, name and model.',

    // ----------[ Model ]----------

    'model.agent.default_name' => 'Agent :number',
    'model.agent.family_label' => ':name #:number',
    'model.agent.default_local_name' => 'Local agent :number',

    // ----------[ Messages ]----------

    'messages.linked_record.line_of' => 'This chat is about :value.',
    'messages.takeover_text.opening' => 'You worked with another driver until now, so this session does not hold what was said last in this chat. You wrote the lines under your own name yourself. Go on from here:',
    'messages.text.attachment_of.get_or_else' => ':heading (:mime_type): open it from there.',
    'messages.text.attachment_of.heading' => 'Attached file :upload, at :path',
    'messages.text.attachment_of.tool_heading' => 'Attached file :upload; read it with the tool uploads_read, inbox :inbox, upload :id',
    'messages.text.origin' => '[inbox=:inbox, message=:number]',

    // ----------[ Navigation ]----------

    'navigation.label.accounts' => 'Accounts',
    'navigation.label.agents' => 'Agents',

    // ----------[ Pages ]----------

    'pages.setups.accounts.another_label' => 'Connect another account',
    'pages.setups.accounts.build_connected_layout.line' => 'Agents on the server use your account.',
    'pages.setups.accounts.build_connected_layout.title' => 'Account connected',
    'pages.setups.accounts.connected_state' => 'Signed in',
    'pages.setups.accounts.continue_label' => 'Continue',
    'pages.setups.accounts.line' => 'Optional. Lets agents run on the server while your machine is off.',
    'pages.setups.accounts.skip_label' => 'Skip for now',
    'pages.setups.accounts.title' => 'Connect an account',
    'pages.account_sign_in.title' => 'Sign in',
    'pages.account_sign_in.opening_text' => 'Opening the sign-in page…',
    'pages.account_sign_in.failed_title' => 'Sign-in failed',

    // ----------[ Reader Effort ]----------

    'reader_effort' => 'Effort',

    // ----------[ Reader Model ]----------

    'reader_model' => 'Model',

    // ----------[ Refused ]----------

    'refused.running_in_host' => ':name is still working for its parent agent. Stop the parent first, then delete it.',
    'refused.observed_only' => ':name was started by its parent agent, which chose its name and settings. They cannot be changed here.',
    'refused.actor_already_used' => 'This actor is already an agent.',
    'refused.delivery_changed' => 'These messages are no longer waiting, or were resumed already.',
    'refused.invalid_parent' => 'This agent already belongs to a parent, or would be its own parent.',
    'refused.key_reused' => 'This key was used before for other work. Use a new key for new work.',
    'refused.delivery_backward' => 'These messages were handed to the agent already.',
    'refused.command_not_running' => 'No command of yours that reads ":command" is running. Name one command of the line exactly as you wrote it.',
    'refused.subject_without_inbox' => 'A turn about an inbox names the inbox.',
    'refused.busy' => ':name is busy. :reason Delete it with force to end its work.',
    'refused.account_unusable' => ':name cannot work on :account where it works now. Choose another account.',

    // ----------[ Resource ]----------

    'resource.action_notice' => ':name saved.',

    // ----------[ Settings ]----------

    'settings.description' => 'When an agent runs a command the journal does not know, it must say what the command does within this many steps.',
    'settings.label' => 'Explain unknown commands within',
    'settings.offline_after.description' => 'An agent that does nothing for this long shows as offline, and the container it worked in stops, if it has one.',
    'settings.offline_after.label' => 'Offline after',
    'settings.offline_after.unit' => 'minutes',
    'settings.unit' => 'steps',

    // ----------[ States ]----------

    'states.turn_messages.at_a_stop' => 'A new message came in. Work on it before you stop. The user gets what you just wrote, so do not repeat it.',
    'states.turn_messages.while_working' => 'A new message came in while you work. Take it into account from here on and cover it in your reply.',
    'states.held_notices.wake' => 'A message is waiting for you in the journal. Read your messages with the journal\'s tool and answer them.',
    'states.root.reply_dropped' => 'You had already replied to message :number, so the answer you gave with the reply command was not sent. A message has one reply.',
    'states.stop_turn.stopped' => 'Your turn was stopped. Stop working now and wait for the next message.',
    'states.classify_commands.on_tool_finished.text' => 'The journal could not classify the command `:text`. Classify it with :tool (the command as shown here and every action it takes) within your next :limit tool uses.',
    'states.classify_commands.refusal' => 'Classify these shell commands with :tool first, each as shown: :commands.',
    'states.waiting.notice' => 'The command you waited for, :title (:command), ended with exit code :exit_code. Read its output and carry on.',
    'states.subagent_results.answer' => "Your subagent :name answered in its inbox [inbox=:inbox, message=:number]:\n\n:body",
    'states.subagent_results.unnamed_answer' => "Your subagent answered in its inbox [inbox=:inbox, message=:number]:\n\n:body",
    'states.subagent.brief' => 'You work as a subagent for the agent that started you. Your work is in inbox :inbox, its newest part in message :number. When it is done, answer there with what you found or changed.',
    'states.messages.reacted' => ':name reacted :reaction to your message :number.',

    // ----------[ Title ]----------

    'title' => 'Agents',

    // ----------[ Instructions ]----------

    'instructions.placeholders.agent_name' => 'The name of the agent',

    // ----------[ Reader ]----------

    'reader.body' => 'Send :name a message to give it work. Use Change driver to run it on another model.',
    'reader.delivery' => 'Delivery',
    'reader.delivery_failed' => 'Could not deliver the files. The agent keeps its current instructions.',
    'reader.files' => 'Files',
    'reader.family' => 'Family',
    'reader.parent' => 'Parent',
    'reader.parent_removed' => 'Deleted',
    'reader.child' => 'Subagent',
    'reader.more_children' => '{1} 1 more subagent|[2,*] :count more subagents',
    'reader.native_body' => 'Its parent\'s driver started :name and runs it. The journal shows what it does, but you cannot message or change it.',
    'reader.own_folder' => 'Own folder',
    'reader.own_folder_note' => 'Work outside a project',
    'reader.session_programs' => 'Programs: :names.',
    'reader.session_used' => 'Last used :time',
    'reader.resume' => 'Resume',
    'reader.sessions' => 'Sessions',
    'reader.waiting' => 'Waiting',
    'reader.waiting_messages' => '{1} 1 message|[2,*] :count messages',
    'reader.waiting_reason' => 'The agent could not start.',
    'reader.waiting_uncertain' => 'The agent may have received these. Check the conversation before you send them again.',
    'reader.start_fresh' => 'Start fresh',
    'reader.start_fresh_confirm' => 'Start a fresh session on :program? The agent keeps its chats and files; :program forgets what it was working on.',
    'reader.files_in_use' => 'Instructions and skills',
    'reader.files_waiting' => 'Waiting to publish',
    'reader.version' => 'Version :number',

    // ----------[ List ]----------

    'list.native_line' => 'Native subagent',

    // ----------[ Notices ]----------

    'notices.message' => "A new message came in from your chat:\n\n:message\n\nAnswer it in this conversation: your answer shows in the chat.",

    // ----------[ Panel Of ]----------

    'panel_of.label' => 'Agent panels',

    // ----------[ Mark ]----------

    'mark.request' => 'Agent request',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.journal' => 'Journal',
    'filters.list.label.terminal' => 'Terminal',
];
