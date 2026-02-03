<?php

use Illuminate\Support\Facades\Route;
use DebugFlow\Facades\DebugFlow;

Route::get('/debugflow-test', function () {
    DebugFlow::log('Hello from Laravel!')->green()->label('Laravel Test');
    
    DebugFlow::dump([
        'message' => 'Test data from Laravel',
        'timestamp' => now(),
        'app' => [
            'name' => config('app.name'),
            'env' => config('app.env'),
            'debug' => config('app.debug')
        ]
    ])->purple()->label('Laravel Config')->tag('laravel', 'test');
    
    try {
        throw new \Exception('Test exception from Laravel');
    } catch (\Exception $e) {
        DebugFlow::exception($e)->red()->label('Laravel Exception');
    }
    
    $result = DebugFlow::measure('database-query', function() {
        sleep(1);
        return 'Query completed';
    });
    
    DebugFlow::log($result)->blue()->label('Measure Result');
    
    df('Using helper function')->orange();
    ray(['helper' => 'ray() works too'])->pink();
    
    return response()->json([
        'message' => 'Check DebugFlow desktop app to see the results!',
        'tests' => [
            'log',
            'dump',
            'exception',
            'measure',
            'helpers'
        ]
    ]);
});

Route::get('/debugflow-query-test', function () {
    \Illuminate\Support\Facades\DB::table('users')->get();
    
    return 'Query logged (if DEBUGFLOW_QUERIES=true)';
});
