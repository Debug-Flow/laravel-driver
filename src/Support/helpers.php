<?php

use DebugFlow\Client\DebugFlowClient;

if (!function_exists('df')) {
    function df(...$args)
    {
        if (count($args) === 0) {
            return app(DebugFlowClient::class);
        }
        
        $client = app(DebugFlowClient::class);
        
        foreach ($args as $arg) {
            $client->dump($arg);
        }
        
        return $args[0] ?? null;
    }
}

if (!function_exists('ray')) {
    function ray(...$args)
    {
        return df(...$args);
    }
}
