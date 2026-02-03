<?php

namespace DebugFlow\Events;

use Illuminate\Support\Facades\Event;
use DebugFlow\Client\DebugFlowClient;

class EventCapture
{
    protected DebugFlowClient $client;
    protected array $capturedEvents = [];
    
    public function __construct(DebugFlowClient $client)
    {
        $this->client = $client;
    }
    
    public function register()
    {
        Event::listen('*', function ($eventName, $payload) {
            if ($this->shouldCapture($eventName)) {
                $this->captureEvent($eventName, $payload);
            }
        });
    }
    
    protected function shouldCapture($eventName): bool
    {
        $excluded = [
            'Illuminate\Log\Events\MessageLogged',
            'Illuminate\Database\Events\QueryExecuted',
            'Illuminate\Foundation\Http\Events\RequestHandled',
        ];
        
        foreach ($excluded as $pattern) {
            if (str_starts_with($eventName, $pattern)) {
                return false;
            }
        }
        
        return true;
    }
    
    protected function captureEvent($eventName, $payload)
    {
        $eventData = [
            'name' => $eventName,
            'payload' => $this->serializePayload($payload),
            'listeners' => Event::hasListeners($eventName) ? count(Event::getListeners($eventName)) : 0,
            'time' => microtime(true)
        ];
        
        $this->client->event($eventName, $eventData)->purple()->label('📡 Event');
        
        $this->capturedEvents[] = $eventData;
    }
    
    protected function serializePayload($payload)
    {
        if (empty($payload)) {
            return null;
        }
        
        $serialized = [];
        foreach ($payload as $item) {
            if (is_object($item)) {
                $serialized[] = [
                    'class' => get_class($item),
                    'properties' => $this->getObjectProperties($item)
                ];
            } else {
                $serialized[] = $item;
            }
        }
        
        return $serialized;
    }
    
    protected function getObjectProperties($object)
    {
        $reflection = new \ReflectionClass($object);
        $properties = [];
        
        foreach ($reflection->getProperties() as $property) {
            if ($property->isPublic()) {
                $properties[$property->getName()] = $property->getValue($object);
            }
        }
        
        return $properties;
    }
    
    public function getCapturedEvents(): array
    {
        return $this->capturedEvents;
    }
}
