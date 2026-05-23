<?php

namespace App\Enums;

enum IncomingEmailStatus: string
{
    case Received = 'received';
    case Processed = 'processed';
    case Failed = 'failed';
}
