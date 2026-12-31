<?php

declare(strict_types=1);

$socket = @stream_socket_client('unix://'.($argv[1] ?? '/run/journal-tunnel/control.sock'), timeout: 1.0);
if ($socket === false) {
    exit(1);
}

$request = stream_get_contents(STDIN, 16385);
if ($request === false || strlen($request) > 16384 || fwrite($socket, $request) !== strlen($request)) {
    exit(1);
}

// A tunnel that is open prints nothing for days, so the wait for its next line has no end.
stream_set_timeout($socket, -1);

exit(stream_copy_to_stream($socket, STDOUT) === false ? 1 : 0);
