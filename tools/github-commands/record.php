<?php

declare(strict_types=1);

use Tools\GithubCommands\CommandRecorder;
use Tools\GithubCommands\GithubSchema;

/*
 * Runs each command of commands.txt against a made-up GitHub and writes their requests: record.php <folder> <recording>.
 * The folder holds the command line and GitHub's public schema, as record.sh puts them there.
 */

require dirname(__DIR__, 2).'/vendor/autoload.php';
require __DIR__.'/GithubSchema.php';
require __DIR__.'/MadeUpGithub.php';
require __DIR__.'/CommandRecorder.php';

[, $folder, $recording] = $argv;

$recorder = new CommandRecorder(new GithubSchema((string) file_get_contents("{$folder}/schema.graphql")), $folder);
$lines = file(__DIR__.'/commands.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
$commands = array_map(
    static fn (string $command): string => (string) json_encode($recorder->record($command), JSON_UNESCAPED_SLASHES),
    $lines,
);

preg_match('/version (\S+)/', (string) shell_exec("{$folder}/bin/gh --version"), $version);

file_put_contents($recording, "{\n\"version\": \"{$version[1]}\",\n\"commands\": [\n".implode(",\n", $commands)."\n]\n}\n");
