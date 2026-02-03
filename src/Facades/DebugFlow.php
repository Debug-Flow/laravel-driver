<?php

namespace DebugFlow\Facades;

use Illuminate\Support\Facades\Facade;

class DebugFlow extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'debugflow';
    }
}
