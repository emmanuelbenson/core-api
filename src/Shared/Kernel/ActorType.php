<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

enum ActorType: string
{
    case Guest = 'guest';
    case Customer = 'customer';
    case Vendor = 'vendor';
    case Admin = 'admin';
    case System = 'system';
}
