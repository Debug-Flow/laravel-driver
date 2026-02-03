<?php

namespace DebugFlow\Database;

use Illuminate\Database\Events\QueryExecuted;
use DebugFlow\Client\DebugFlowClient;

class SlowQueryDetector
{
    protected DebugFlowClient $client;
    protected float $threshold;
    protected array $slowQueries = [];
    
    public function __construct(DebugFlowClient $client, float $threshold = 100.0)
    {
        $this->client = $client;
        $this->threshold = $threshold;
    }
    
    public function handle(QueryExecuted $event)
    {
        if ($event->time >= $this->threshold) {
            $queryData = [
                'sql' => $event->sql,
                'bindings' => $event->bindings,
                'time' => $event->time,
                'connection' => $event->connectionName,
                'is_slow' => true,
                'threshold' => $this->threshold
            ];
            
            $this->slowQueries[] = $queryData;
            
            $this->client->query($event->sql, $event->bindings, $event->time)
                ->red()
                ->large()
                ->label('🐌 Slow Query')
                ->tag('slow', 'performance');
        }
    }
    
    public function getSlowQueries(): array
    {
        return $this->slowQueries;
    }
    
    public function getStats(): array
    {
        if (empty($this->slowQueries)) {
            return [
                'count' => 0,
                'avg_time' => 0,
                'max_time' => 0,
                'total_time' => 0
            ];
        }
        
        $times = array_column($this->slowQueries, 'time');
        
        return [
            'count' => count($this->slowQueries),
            'avg_time' => array_sum($times) / count($times),
            'max_time' => max($times),
            'total_time' => array_sum($times)
        ];
    }
}
