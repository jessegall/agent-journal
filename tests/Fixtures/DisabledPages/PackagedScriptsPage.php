<?php

declare(strict_types=1);

namespace Tests\Fixtures\DisabledPages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Domain\Scripts\Http\Requests\ScriptIndexRequest;

/**
 * A page of a package at the address of the journal's list of scripts.
 */
#[Route('/scripts', 'scripts.index')]
#[PageRequest(ScriptIndexRequest::class)]
final class PackagedScriptsPage extends ScriptsPageLayout {}
