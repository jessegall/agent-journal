<?php

declare(strict_types=1);

return [
    // ----------[ Address Required ]----------

    'address_required' => 'Use an HTTPS address.',

    // ----------[ All ]----------

    'all' => 'All',

    // ----------[ Allowed ]----------

    'allowed' => ':places · :memory each · :disk disk',

    // ----------[ Already Connected ]----------

    'already_connected' => 'This replaces the current connection',

    // ----------[ Browser Warned ]----------

    'browser_warned' => 'If your browser shows a security warning, copy the command on the machine that runs the journal.',

    // ----------[ Cannot Update ]----------

    'cannot_update' => 'Update failed · Connect again',

    // ----------[ Clock Wrong ]----------

    'clock_wrong' => 'Clock out of sync',

    // ----------[ Command Path ]----------

    'command_path' => 'To open it again, type journal in a new terminal.',

    // ----------[ Confirm Remove ]----------

    'confirm_remove' => 'Remove this machine?',

    // ----------[ Confirm Remove Off ]----------

    'confirm_remove_off' => 'Remove this machine? It is offline, so also run journal-machine remove on it.',

    // ----------[ Confirm Stop ]----------

    'confirm_stop' => 'Remove this permission?',

    // ----------[ Connect ]----------

    'connect' => 'Connect',

    // ----------[ Domain ]----------

    'domain.description' => 'The machines that can connect to this journal.',
    'domain.title' => 'Machines',

    // ----------[ Duplicate ]----------

    'duplicate' => 'Duplicate connection · Needs you',

    // ----------[ Exists Accept ]----------

    'exists_accept' => 'Replace connection',

    // ----------[ Exists Title ]----------

    'exists_title' => 'Already connected',

    // ----------[ Failed ]----------

    'failed' => 'Couldn’t connect',

    // ----------[ Frontend ]----------

    'frontend.actions' => 'Machine actions',
    'frontend.allowed' => 'Allowed',
    'frontend.compare' => 'Make sure these words match on the machine',
    'frontend.empty' => 'No machines yet',
    'frontend.from' => 'From :address',
    'frontend.runs_processes' => 'Runs processes',
    'frontend.hosts_agents' => 'Hosts agents',
    'frontend.no_answer' => 'Not connecting? Get a new command',
    'frontend.on' => 'On',
    'frontend.off' => 'Off',
    'frontend.since' => 'Since :time',
    'frontend.status_advice' => 'Run journal-machine status on the machine before you get a new command',
    'frontend.who' => 'You, your agents and journal owners can view and stop processes here',
    'frontend.here_name' => 'The name “here” is reserved. Rename this machine.',
    'frontend.limit' => 'Agent limit · :limit',
    'frontend.paste' => 'Paste in a terminal on the machine',

    // ----------[ Hosts Agents ]----------

    'hosts_agents' => 'Hosts agents',

    // ----------[ Internet ]----------

    'internet' => 'Internet',

    // ----------[ Internet Description ]----------

    'internet_description' => 'Machines can connect through the HTTPS address',

    // ----------[ Internet Off ]----------

    'internet_off' => 'Off',

    // ----------[ Internet On ]----------

    'internet_on' => 'On',

    // ----------[ Key Refused ]----------

    'key_refused' => 'Machine connection refused',

    // ----------[ Key Taken ]----------

    'key_taken' => 'Key in use · Get a new command',

    // ----------[ Keys Not Made ]----------

    'keys_not_made' => 'Couldn’t create the keys · Try again',

    // ----------[ Last Seen ]----------

    'last_seen' => 'Last seen',

    // ----------[ Line ]----------

    'line' => 'Machines connected to this journal',

    // ----------[ Line Expired ]----------

    'line_expired' => 'Command expired · Get a new one',

    // ----------[ Log Kept ]----------

    'log_kept' => 'Machine log',

    // ----------[ Log Kept Description ]----------

    'log_kept_description' => 'Across all machines. Older lines are deleted.',

    // ----------[ Log Kept Unit ]----------

    'log_kept_unit' => 'lines',

    // ----------[ Mcp ]----------

    'mcp.machines.description' => 'List your user’s machines: id, connection state, drivers and whether each runs processes.',

    // ----------[ More Room ]----------

    'more_room' => 'Requests more · :places processes · :memory each · :disk disk',

    // ----------[ More Room Allow ]----------

    'more_room_allow' => 'Allow',

    // ----------[ Name Taken ]----------

    'name_taken' => 'Name in use · Choose another',

    // ----------[ Needs Terminal ]----------

    'needs_terminal' => 'Run the command in a terminal.',

    // ----------[ Network ]----------

    'network' => 'My network',

    // ----------[ Network Description ]----------

    'network_description' => 'Machines can connect over your own network',

    // ----------[ Network Local ]----------

    'network_local' => 'On',

    // ----------[ Network Needs Docker ]----------

    'network_needs_docker' => 'Unavailable · Requires OrbStack 2.3 or later, or Docker Desktop',

    // ----------[ Network Off ]----------

    'network_off' => 'Off',

    // ----------[ Network Starting ]----------

    'network_starting' => 'Starting network…',

    // ----------[ Nobody Works ]----------

    'nobody_works' => 'Dedicated machine',

    // ----------[ Not Cleaned ]----------

    'not_cleaned' => ':name · Not cleaned up · Run journal-machine remove on the machine',

    // ----------[ No Door ]----------

    'no_door' => 'Turn on My network',

    // ----------[ Not Connected ]----------

    'not_connected' => 'Commands expire after 5 minutes. Get a new one in the journal',

    // ----------[ Offer ]----------

    'offer' => 'Connect machine',

    // ----------[ Offer Host ]----------

    'offer_host' => 'Connect agent host',

    // ----------[ Offline ]----------

    'offline' => 'Offline',

    // ----------[ Online ]----------

    'online' => 'Online',

    // ----------[ Other Machine ]----------

    'other_machine' => 'This machine belongs to another user',

    // ----------[ Own Machine ]----------

    'own_machine' => 'Approve machine',

    // ----------[ Personal Places ]----------

    'personal_places' => ':places of :approved processes',

    // ----------[ Places ]----------

    'places' => ':places processes',

    // ----------[ Health ]----------

    'health.program_download' => 'Download failed',
    'health.program_files' => 'Checksum mismatch',
    'health.program_seal' => 'Invalid signature',

    // ----------[ Program ]----------

    'program.failed' => 'Download failed',
    'program.getting' => 'Preparing command…',

    // ----------[ Remove ]----------

    'remove' => 'Remove',

    // ----------[ Request Changed ]----------

    'request_changed' => 'Command used by another machine · Get a new command',

    // ----------[ Required Tools ]----------

    'required_tools' => 'Couldn’t download jq. Check your connection, then press Enter to try again:',

    // ----------[ Rename ]----------

    'rename' => 'Rename',

    // ----------[ Retry ]----------

    'retry' => 'Try again',

    // ----------[ Room Changed ]----------

    'room_changed' => 'Request changed · Review it again',

    // ----------[ Room Line ]----------

    'room_line' => ':agents of :limit agents · :memory free',

    // ----------[ Room Line Waiting ]----------

    'room_line_waiting' => ':agents of :limit agents · :memory free · :waiting queued',

    // ----------[ Script Cancelled ]----------

    'script_cancelled' => 'Not connected',

    // ----------[ Script Changed ]----------

    'script_changed' => 'Checksum doesn’t match',

    // ----------[ Script Connected ]----------

    'script_connected' => 'Connected · Runs processes',

    // ----------[ Script Continue ]----------

    'script_continue' => 'Continue',

    // ----------[ Script Expired ]----------

    'script_expired' => 'Command expired',

    // ----------[ Script Failed ]----------

    'script_failed' => 'Couldn’t connect',

    // ----------[ Script Hint New ]----------

    'script_hint_new' => 'Get a new command in the journal: Settings, Machines, Connect machine',

    // ----------[ Script Hint Retry ]----------

    'script_hint_retry' => 'Check your network connection',

    // ----------[ Script Jq ]----------

    'script_jq' => 'Downloading jq for the setup.',

    // ----------[ Script Jq Missing ]----------

    'script_jq_missing' => 'Install jq, then run the command again',

    // ----------[ Script Line ]----------

    'script_line' => 'This machine will run processes for the journal at :address.',

    // ----------[ Script Disk ]----------

    'script_disk' => 'Disk space',

    // ----------[ Script Memory ]----------

    'script_memory' => 'Memory per process',

    // ----------[ Script Name ]----------

    'script_name' => 'Name',

    // ----------[ Script No ]----------

    'script_no' => 'No',

    // ----------[ Script Places ]----------

    'script_places' => 'Processes at once',

    // ----------[ Script Start Again ]----------

    'script_start_again' => 'Start again',

    // ----------[ Script Starts At Login ]----------

    'script_starts_at_login' => 'Starts at login',

    // ----------[ Script Step Check ]----------

    'script_step_check' => 'Check',

    // ----------[ Script Step Connect ]----------

    'script_step_connect' => 'Connect',

    // ----------[ Script Step Program ]----------

    'script_step_program' => 'Download',

    // ----------[ Script Step Ready ]----------

    'script_step_ready' => 'Prepare',

    // ----------[ Script Terminal ]----------

    'script_terminal' => 'Run this command in a terminal',

    // ----------[ Script Title ]----------

    'script_title' => 'Connect this machine',

    // ----------[ Script Unreachable ]----------

    'script_unreachable' => 'Couldn’t reach the journal',

    // ----------[ Script Unsupported ]----------

    'script_unsupported' => 'This system is not supported',

    // ----------[ Script Used ]----------

    'script_used' => 'Command already used',

    // ----------[ Script Yes ]----------

    'script_yes' => 'Yes',

    // ----------[ Service Down ]----------

    'service_down' => 'Machines can’t connect right now',

    // ----------[ Set Limit ]----------

    'set_limit' => 'Agent limit',

    // ----------[ Shared Chat ]----------

    'shared_chat' => 'Chats shared with others can’t start on this machine.',

    // ----------[ Somebody Works ]----------

    'somebody_works' => 'Personal machine',

    // ----------[ Stop ]----------

    'stop' => 'Remove',

    // ----------[ Tests By Itself ]----------

    'tests_by_itself' => 'All tests',

    // ----------[ Tests Named Only ]----------

    'tests_named_only' => 'Selected tests only',

    // ----------[ Title ]----------

    'title' => 'Machines',

    // ----------[ Walls Administrator ]----------

    'walls_administrator' => 'Docker usually runs as root · In WSL it runs in a virtual machine',

    // ----------[ Walls Virtual ]----------

    'walls_virtual' => 'Runs in a virtual machine',

    // ----------[ Trust ]----------

    'trust' => 'Enter your Mac password to trust the journal’s certificate',

    // ----------[ Trust Accept ]----------

    'trust_accept' => 'Continue',

    // ----------[ Trust Title ]----------

    'trust_title' => 'Trust certificate',

    // ----------[ Unreachable ]----------

    'unreachable' => 'Couldn’t reach the journal. Check that both machines are on the same network.',

    // ----------[ Spotlight ]----------

    'spotlight.connect' => 'Connect machine',

    // ----------[ With Answers ]----------

    'with_answers' => ':line · :attended · :tests',
];
