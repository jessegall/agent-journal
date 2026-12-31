<?php

declare(strict_types=1);

use Domain\Artifacts\Http\Play\PlayAnswer;
use Domain\Artifacts\Http\Play\PlayHeaders;
use Domain\Artifacts\Http\Play\PlayPages;
use Domain\Artifacts\Still\PlayShell;
use Domain\Artifacts\Still\PlaySource;
use Domain\Artifacts\Still\PlayWriter;
use Domain\Artifacts\Still\ScreenShell;
use Illuminate\Contracts\Console\Kernel;

/**
 * Writes what the door of Play answers, and one playing file, as the journal itself makes them, for the walk:
 * php tools/play-lock-walk/export.php with JOURNAL_WITHOUT_DATABASE=yes.
 */
$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$door = 'http://127.0.0.1:47200';
$journal = 'http://localhost:47100';
$answer = static fn (PlayAnswer $sent): array => [
    'headers' => array_map(static fn (array $values): string => implode(', ', $values), $sent->headers->allPreserveCase()),
    'body' => (string) $sent->getContent(),
];

$pages = $app->make(PlayPages::class);
$still = static fn (string $name): string => (string) file_get_contents("{$root}/domain/Artifacts/resources/still/{$name}");
$writer = new PlayWriter(new ScreenShell($still('shell.html')), new PlayShell($still('play.html'), $still('play.js')));
$design = $writer->write(new PlaySource([
    'home' => '<style>.title{color:rgb(200, 0, 0)}</style><h1 class="title">Home</h1><input id="note">'
        .'<button id="go" data-screen="done">Pay</button><div id="row" data-screen="done">Paid before</div>',
    'done' => '<style>.title{color:rgb(0, 0, 200)}</style><h1 class="title">Paid</h1>'
        .'<button id="back" data-screen="home">Back</button><button id="count" onclick="this.textContent++">0</button>',
]));

$played = static fn (string $screen): string => $writer->write(new PlaySource(['home' => $screen]))->html;

// A link over the whole screen, which only a script can make, and a note of what the page did with each press on it.
$linked = '<p>x</p><script>window.did={};window.seen={};const a=document.createElement("a");a.id="go";'
    .'a.href="LINK_TARGET";a.textContent="x";a.style.cssText="position:fixed;inset:0;display:block";document.body.append(a);'
    .'for(const t of ["contextmenu","dragstart"])addEventListener(t,e=>{seen[t]=e.defaultPrevented});</script>';

// What a design tries at the journal around it, each as a screen of its own; the walk presses `go` and looks at the journal.
$pressed = static fn (string $body): string => $played('<button id="go" style="position:fixed;top:60px;right:20px;'
    .'width:80px;height:40px">Go</button><script>'.$body.'</script>');
$go = 'document.getElementById("go").onclick=()=>';
// A link to another artifact that the design names by itself and by a click of its own as it loads, before any hand does.
$other = '01arz3ndektsv4rrffq69g5fav';
$links = $played('<button id="go" data-artifact="'.$other.'" style="position:fixed;top:60px;right:20px;width:80px;'
    .'height:40px">Go</button><script>parent.postMessage("artifact:'.$other.'","*");'
    .'document.getElementById("go").click()</script>');
$trials = [
    'links' => $links,
    'leaves' => $pressed($go.'{for(const way of [()=>{top.location="JOURNAL/record?top"},()=>{parent.parent.location="JOURNAL/record?up"},'
        .'()=>open("JOURNAL/record?open"),()=>{const a=document.createElement("a");a.href="JOURNAL/record?link";a.target="_top";'
        .'document.body.append(a);a.click()},()=>top.close(),()=>history.go(-1)]){try{way()}catch{}}}'),
    'speaks' => $pressed($go.'speechSynthesis.speak(new SpeechSynthesisUtterance("one ".repeat(5000)))'),
    'closes' => $pressed('addEventListener("pointerdown",()=>parent.postMessage("closed","*"))'),
    'focuses' => $pressed($go.'setTimeout(()=>{try{top.focus()}catch{}},500)'),
    'remembers' => $pressed($go.'{for(let at=0;at<60;at++){try{history.pushState({at},"")}catch{}}}'),
];

$written = [
    'page' => $answer($pages->page('TICKET', $journal)),
    'probes' => [
        'open' => $answer($pages->probe($door, false, $journal)),
        'walled' => $answer($pages->probe($door, true, $journal)),
    ],
    'screen' => $answer(new PlayAnswer(PlayAnswer::HTTP_OK, PlayHeaders::screen($journal)))['headers'],
    'ping' => $answer(new PlayAnswer(PlayAnswer::HTTP_NO_CONTENT, PlayHeaders::refusal()))['headers'],
    'design' => $design->html,
    'linkRaw' => $linked,
    'linkPlayed' => $played($linked),
    'saved' => $played('<p>x</p><script>fetch("LINK_TARGET",{mode:"no-cors"})</script>'),
    'trials' => str_replace('JOURNAL', $journal, $trials),
];

file_put_contents(__DIR__.'/door.json', json_encode($written, JSON_THROW_ON_ERROR));
