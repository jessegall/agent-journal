<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * How far a segment's output was interpreted: no approved reader yet, read while still running, read whole and valid,
 * read whole with problems, or the reader itself failed.
 *
 * @deprecated
 */
enum InterpretationStatus: string
{
    case AwaitingReader = 'awaiting_reader';
    case Provisional = 'provisional';
    case Valid = 'valid';
    case Invalid = 'invalid';
    case ReaderFailed = 'reader_failed';
}
