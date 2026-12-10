<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageActions\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Inertia\ResponseFactory;

final readonly class RenderingController
{
    public function __construct(private ResponseFactory $inertia) {}

    public function index(): Response
    {
        return $this->inertia->render('notes/Index', []);
    }

    public function show(): mixed
    {
        return Inertia::render('notes/Show', []);
    }
}
