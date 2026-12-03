# HTTP requests go through the HTTP client

- Every HTTP request the journal sends goes through Laravel's HTTP client (`Illuminate\Http\Client\Factory` or `Http`), the Docker Engine API on its unix socket included (`withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $socket]])`).
- Never build a request as text, with a request line and headers joined by `\r\n`, and never write one to a socket with `stream_socket_client` and `fwrite`.
- A long response is read as it streams, through the client's handler, never through a hand-opened socket.
- A test fakes the client with `Http::fake()` or plays a real recording (rule 116), never a hand-written socket answer.
