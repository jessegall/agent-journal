<?php

declare(strict_types=1);

return [
    // ----------[ Dockerfile ]----------

    'dockerfile.command' => 'The third line must be CMD with a JSON list, such as CMD ["node", "/app/shop.js"]',
    'dockerfile.copy' => 'The second line must be COPY . /app',
    'dockerfile.directive' => 'Parser directives such as # syntax= are not allowed.',
    'dockerfile.from' => 'The first line must be FROM with the pinned Node image.',
    'dockerfile.missing' => 'FROM, COPY . /app and CMD are all needed.',
    'dockerfile.more' => 'Only three instructions are allowed.',

    // ----------[ Domain ]----------

    'domain.description' => 'Run a project\'s commit as a closed app to look at.',
    'domain.title' => 'Demos',

    // ----------[ Limits ]----------

    'limits.memory' => 'memory',
    'limits.processes' => 'processes',
    'limits.processor' => 'processor use',
    'limits.swap' => 'swap',
    'limits.unknown' => 'resources',

    // ----------[ Mcp ]----------

    'mcp.tools.create.commit.description' => 'The full id of the commit to run.',
    'mcp.tools.create.data.description' => 'What the app keeps: fresh starts with new data each time.',
    'mcp.tools.create.description' => 'Run one commit of a project as a closed web app the user can open. The commit must be sent to the project first. The app has no network; it must serve HTTP on the port.',
    'mcp.tools.create.done' => 'Created a demo',
    'mcp.tools.create.file.description' => 'The path of the Dockerfile in the commit.',
    'mcp.tools.create.name.description' => 'The name people see, such as Weekend shop.',
    'mcp.tools.create.port.description' => 'The port the app serves HTTP on.',
    'mcp.tools.create.project.description' => 'The id of the project.',
    'mcp.tools.create.service.description' => 'A short name for the app, such as web.',

    // ----------[ Refusals ]----------

    'refusals.differs' => 'This commit already has a demo with other settings.',
    'refusals.differs_next' => 'Delete demo :demo first, or commit a change.',
    'refusals.disk_full' => 'The disk has less than 5 GB free.',
    'refusals.docker_disabled' => 'docker_disabled',
    'refusals.docker_disabled_next' => 'Ask the project owner to enable Docker.',
    'refusals.commit_too_large' => 'The commit holds more than 500 MB or 50,000 files and folders',
    'refusals.commit_too_large_next' => 'Take large files out, commit, and send the new commit.',
    'refusals.dockerfile' => 'Line :line: :reason',
    'refusals.dockerfile_next' => 'A demo Dockerfile has three lines: FROM the pinned Node image, COPY . /app, CMD.',
    'refusals.file_too_large' => ':file is larger than 64 KB',
    'refusals.file_too_large_next' => 'Make it smaller, commit, and send the new commit.',
    'refusals.ignore_pattern' => '.dockerignore line :line can\'t be applied',
    'refusals.ignore_pattern_next' => 'Use plain names, * and ? only, commit and send the new commit.',
    'refusals.image_unavailable' => 'Demo image unavailable',
    'refusals.image_unavailable_next' => 'Ask the owner to install the demo image.',
    'refusals.missing_commit' => 'The project does not have this commit.',
    'refusals.missing_commit_next' => 'Send this commit to the project first.',
    'refusals.missing_file' => 'The commit has no file :file.',
    'refusals.missing_file_next' => 'Name a Dockerfile that is committed.',
    'refusals.missing_limit' => 'This machine cannot limit demo :limit',
    'refusals.not_available' => 'Demos don\'t run in a cluster yet',
    'refusals.no_file_access' => 'You have no ready folder of this project that you may write in.',
    'refusals.no_file_access_next' => 'Ask for a folder of the project with Docker access, then try again.',
    'refusals.no_space' => 'No space left for demos. The largest are: :demos',
    'refusals.no_space_demo' => '":name" (:size, :page)',
    'refusals.no_space_next' => 'Ask someone who manages their project to delete one on its page.',
    'refusals.no_project' => 'You can\'t manage a project with that id.',
    'refusals.no_room' => 'No room right now',
    'refusals.unsafe_path' => 'The commit holds a link, submodule or path outside the project: :path',
    'refusals.unsafe_path_next' => 'Remove it, commit, and send the new commit.',
    'refusals.wrong_state' => 'The demo can\'t do that now.',

    // ----------[ Open ]----------

    'open.title' => 'Starting :name…',
    'open.low_memory' => 'Low memory',

    // ----------[ Failures ]----------

    'failures.no_answer' => 'No answer from the app',
    'failures.app_exited' => 'The app stopped',
    'failures.missing_limit' => 'This machine cannot limit demo processes',
    'failures.image_unavailable' => 'Demo image unavailable',
    'failures.no_room' => 'No room right now',

    // ----------[ Frontend ]----------

    'frontend.open.journal' => 'Journal',
    'frontend.open.title' => 'Starting :name…',
    'frontend.open.starting' => 'Starting',
    'frontend.open.checking' => 'Checking the app',
    'frontend.open.warning' => 'Use sample data. Don’t sign in here.',
    'frontend.open.stopped' => 'Stopped',
    'frontend.open.failed' => 'Failed',
    'frontend.open.again' => 'Open again',
    'frontend.open.try_again' => 'Try again',
    'frontend.open.expired' => 'Link expired',
    'frontend.open.unavailable' => 'Demo address unavailable',
    'frontend.open.check.reach' => 'Browser can’t open address',
    'frontend.open.check.cookies' => 'Browser sends journal cookies to demo',
    'frontend.open.check.site' => 'Browser doesn’t isolate demo',
    'frontend.show.demo' => 'Demo',
    'frontend.show.open' => 'Open',
    'frontend.show.start' => 'Start',
    'frontend.show.stop' => 'Stop',
    'frontend.show.try_again' => 'Try again',
    'frontend.show.details' => 'Details',
    'frontend.show.project' => 'Project',
    'frontend.show.delete' => 'Delete',
    'frontend.show.cancel' => 'Cancel',
    'frontend.show.delete_title' => 'Delete “{name}”?',
    'frontend.show.delete_text' => 'This can’t be undone.',
    'frontend.show.more' => 'More actions',

    // ----------[ States ]----------

    'states.made' => 'Stopped',
    'states.starting' => 'Starting',
    'states.running' => 'Running',
    'states.idle' => 'Idle',
    'states.stopped' => 'Stopped',
    'states.failed' => 'Failed',
    'states.deleted' => 'Deleted',
];
