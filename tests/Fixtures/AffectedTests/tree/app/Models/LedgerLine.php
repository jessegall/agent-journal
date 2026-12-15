<?php
namespace App\Models;
use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Attributes\Table;
#[Table('ledger_lines')]
final class LedgerLine extends RootModel {}
