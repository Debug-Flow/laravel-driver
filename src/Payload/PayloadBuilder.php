<?php

namespace DebugFlow\Payload;

use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;

class PayloadBuilder
{
    public function buildOrigin(): array
    {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 15);
        
        $frame = collect($backtrace)
            ->filter(fn($frame) => 
                isset($frame['file']) && 
                !str_contains($frame['file'], 'DebugFlow') &&
                !str_contains($frame['file'], 'vendor')
            )
            ->first();
        
        return [
            'driver' => 'laravel',
            'version' => '1.0.0',
            'file' => $frame['file'] ?? 'unknown',
            'line' => $frame['line'] ?? 0,
            'function' => $frame['function'] ?? null,
            'class' => $frame['class'] ?? null,
        ];
    }
    
    public function serialize($data, int $depth = 0, array &$seen = [])
    {
        if ($depth > 10) {
            return '[Max Depth Reached]';
        }
        
        if (is_object($data)) {
            $hash = spl_object_hash($data);
            if (in_array($hash, $seen)) {
                return '[Circular]';
            }
            $seen[] = $hash;
        }
        
        if ($data instanceof Collection) {
            return $this->serializeCollection($data, $depth, $seen);
        }
        
        if ($data instanceof Model) {
            return $this->serializeModel($data, $depth, $seen);
        }
        
        if (is_object($data)) {
            return $this->serializeObject($data, $depth, $seen);
        }
        
        if (is_array($data)) {
            $result = [];
            foreach ($data as $key => $value) {
                $result[$key] = $this->serialize($value, $depth + 1, $seen);
            }
            return $result;
        }
        
        if (is_resource($data)) {
            return '[Resource: ' . get_resource_type($data) . ']';
        }
        
        return $data;
    }
    
    protected function serializeCollection(Collection $collection, int $depth, array &$seen): array
    {
        return [
            '__type' => 'collection',
            'class' => get_class($collection),
            'items' => $this->serialize($collection->toArray(), $depth + 1, $seen),
            'count' => $collection->count()
        ];
    }
    
    protected function serializeModel(Model $model, int $depth, array &$seen): array
    {
        return [
            '__type' => 'eloquent_model',
            'class' => get_class($model),
            'attributes' => $this->serialize($model->getAttributes(), $depth + 1, $seen),
            'relations' => $this->serialize($model->getRelations(), $depth + 1, $seen),
            'exists' => $model->exists
        ];
    }
    
    protected function serializeObject(object $object, int $depth, array &$seen): array
    {
        if (method_exists($object, '__toString')) {
            return [
                '__type' => 'object',
                'class' => get_class($object),
                'string' => (string)$object
            ];
        }
        
        $reflection = new \ReflectionClass($object);
        $properties = [];
        
        foreach ($reflection->getProperties() as $property) {
            if ($property->isStatic()) {
                continue;
            }
            
            $property->setAccessible(true);
            
            try {
                $value = $property->getValue($object);
                $properties[$property->getName()] = $this->serialize($value, $depth + 1, $seen);
            } catch (\Throwable $e) {
                $properties[$property->getName()] = '[Uninitialized]';
            }
        }
        
        return [
            '__type' => 'object',
            'class' => get_class($object),
            'properties' => $properties
        ];
    }
}
