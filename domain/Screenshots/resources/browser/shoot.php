<?php

declare(strict_types=1);

// Takes the pictures /in/job.json asks for with one headless Chromium, spoken to over a pipe, and prints one line for
// each shot: its picture and what went wrong on the page.

require __DIR__.'/browser.php';
require __DIR__.'/route.php';

$job = json_decode((string) file_get_contents('/in/job.json'), true, flags: JSON_THROW_ON_ERROR);
$gatePort = 0;

if (isset($job['shots'][0]['address'])) {
    // All shots of a run picture the one address asked for.
    $host = (string) parse_url($job['shots'][0]['address'], PHP_URL_HOST);
    $reach = Reach::isWrittenLoopback($host) ? 'own' : 'public';
    $gate = proc_open([PHP_BINARY, '-n', __DIR__.'/gate.php', $reach], [1 => ['pipe', 'w']], $pipes);
    $gatePort = $gate === false ? 0 : (int) fgets($pipes[1]);

    if ($gatePort === 0) {
        exit(1);
    }
}

$browser = Browser::open('/usr/bin/chromium-headless-shell', $gatePort);

try {
    foreach ($job['shots'] as $number => $shot) {
        $report = new Report();

        $line = ['shot' => $number];

        try {
            $address = $shot['address'] ?? Browser::WRITTEN_PAGE;

            if (! isset($shot['address'])) {
                $browser->hold((string) file_get_contents("/in/{$number}.html"));
            }

            $png = $browser->pictureOf($address, $shot, $job, $report);

            // A larger picture is not given, and would push earlier ones out of the bounded log.
            if (strlen($png) <= 5_000_000) {
                $line['png'] = base64_encode($png);
            } else {
                $report->isTooLarge = true;
            }
        } catch (RuntimeException $failure) {
            $report->failures = [$failure->getMessage()];
        }

        echo json_encode([...$line, 'report' => $report], JSON_INVALID_UTF8_SUBSTITUTE), "\n";
    }
} finally {
    $browser->close();

    if (isset($gate)) {
        proc_terminate($gate, 9);
    }
}
