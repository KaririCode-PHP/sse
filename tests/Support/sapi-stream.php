<?php

/*
 * What an application runs under a web server, for SapiOutputTest: PHP's built-in
 * server calls this file for each request. A file in the directory SSE_SIGNALS lets
 * the test and the running request wait for each other.
 */

declare(strict_types=1);

use KaririCode\Sse\Core\Emitter\SseEmitter;
use KaririCode\Sse\Event\SseEvent;

require __DIR__ . '/../../vendor/autoload.php';

$signals = (string) getenv('SSE_SIGNALS');
$emitter = new SseEmitter(retryMilliseconds: 500);
ignore_user_abort(true);
ob_start(); // a buffer of the application, which start() has to end
ob_start();

if ($_SERVER['REQUEST_URI'] === '/until-the-client-leaves') {
    $emitter->start();

    for ($end = microtime(true) + 10; $emitter->isConnected() && microtime(true) < $end; usleep(5_000)) {
        $emitter->ping();
    }

    // The test reads the file as soon as it is there, so it gets its name when it is written.
    file_put_contents($signals . '/answer', $emitter->isConnected() ? 'still connected' : 'the client left');
    rename($signals . '/answer', $signals . '/seen');

    return;
}

$emitter->emit(SseEvent::message('first'));

for ($end = microtime(true) + 10; !is_file($signals . '/first-was-read') && microtime(true) < $end; usleep(5_000)) {
    clearstatcache();
}

$emitter->emit(SseEvent::message(is_file($signals . '/first-was-read') ? 'second' : 'too late'));
$emitter->close();
