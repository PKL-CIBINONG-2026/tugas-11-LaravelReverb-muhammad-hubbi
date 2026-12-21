<?php

namespace App\Enum;

enum ConversationStatus: string
{
    case Pending = 'pending';
    case Open = 'open';
    case Closed = 'closed';

}
