<?php

namespace DebugFlow\Cache;

use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Cache\Events\KeyWritten;
use DebugFlow\Client\DebugFlowClient;

class CacheCapture
{
    protected DebugFlowClient $client;
    protected array $operations = [];
    
    public function __construct(DebugFlowClient $client)
    {
        $this->client = $client;
    }
    
    public function handleCacheHit(CacheHit $event)
    {
        $operation = [
            'type' => 'hit',
            'key' => $event->key,
            'value' => $this->truncateValue($event->value),
            'tags' => $event->tags ?? []
        ];
        
        $this->operations[] = $operation;
        
        $this->client->send('cache', $operation, [
            'label' => '✅ Cache Hit'
        ])->green();
    }
    
    public function handleCacheMissed(CacheMissed $event)
    {
        $operation = [
            'type' => 'miss',
            'key' => $event->key,
            'tags' => $event->tags ?? []
        ];
        
        $this->operations[] = $operation;
        
        $this->client->send('cache', $operation, [
            'label' => '❌ Cache Miss'
        ])->orange();
    }
    
    public function handleKeyWritten(KeyWritten $event)
    {
        $operation = [
            'type' => 'write',
            'key' => $event->key,
            'value' => $this->truncateValue($event->value),
            'seconds' => $event->seconds,
            'tags' => $event->tags ?? []
        ];
        
        $this->operations[] = $operation;
        
        $this->client->send('cache', $operation, [
            'label' => '💾 Cache Write'
        ])->blue();
    }
    
    public function handleKeyForgotten(KeyForgotten $event)
    {
        $operation = [
            'type' => 'forget',
            'key' => $event->key,
            'tags' => $event->tags ?? []
        ];
        
        $this->operations[] = $operation;
        
        $this->client->send('cache', $operation, [
            'label' => '🗑️ Cache Forget'
        ])->red();
    }
    
    protected function truncateValue($value, $maxLength = 100)
    {
        $stringValue = is_string($value) ? $value : json_encode($value);
        
        if (strlen($stringValue) > $maxLength) {
            return substr($stringValue, 0, $maxLength) . '...';
        }
        
        return $stringValue;
    }
    
    public function getOperations(): array
    {
        return $this->operations;
    }
    
    public function getStats(): array
    {
        $stats = [
            'total' => count($this->operations),
            'hits' => 0,
            'misses' => 0,
            'writes' => 0,
            'forgets' => 0
        ];
        
        foreach ($this->operations as $op) {
            $stats[$op['type'] . 's']++;
        }
        
        if ($stats['total'] > 0) {
            $stats['hit_rate'] = round(($stats['hits'] / $stats['total']) * 100, 2);
        }
        
        return $stats;
    }
}
