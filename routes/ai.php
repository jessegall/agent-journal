<?php

declare(strict_types=1);

use App\Mcp\JournalServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', JournalServer::class);
