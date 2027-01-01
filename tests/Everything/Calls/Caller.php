<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

/**
 * Who calls an endpoint of the journal.
 */
enum Caller
{
    // Someone signed in, in a browser.
    case User;

    // Someone who is not signed in.
    case Visitor;

    // The browser posting the form that opens the Play frame.
    case PlayFrame;

    // The program of an agent, with the token of its run.
    case Run;

    // The agent of the central chat, with the token of its run.
    case Agent;

    // A script on the machine of a user, with the key of its linked folder.
    case Folder;

    // The same machine where it fetches the work of agents, with the key for that.
    case FolderAgents;
}
