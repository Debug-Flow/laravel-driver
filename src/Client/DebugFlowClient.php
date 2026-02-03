<?php

namespace DebugFlow\Client;

use Ramsey\Uuid\Uuid;
use DebugFlow\Payload\PayloadBuilder;
use DebugFlow\Transport\HttpTransport;

class DebugFlowClient
{
    protected PayloadBuilder $payloadBuilder;
    protected HttpTransport $transport;
    protected bool $enabled;
    protected array $meta = [];
    protected array $tags = [];
    
    public function __construct(array $config = [])
    {
        $this->enabled = $config['enabled'] ?? true;
        $this->payloadBuilder = new PayloadBuilder();
        $this->transport = new HttpTransport(
            $config['host'] ?? 'localhost',
            $config['port'] ?? 23518,
            $config['timeout'] ?? 1.0,
            $config['log_failures'] ?? false
        );
    }
    
    public function send(string $type, $content, array $meta = []): self
    {
        if (!$this->enabled) {
            return $this;
        }
        
        $message = [
            'uuid' => Uuid::uuid4()->toString(),
            'timestamp' => microtime(true),
            'type' => $type,
            'origin' => $this->payloadBuilder->buildOrigin(),
            'payload' => [
                'content' => $this->payloadBuilder->serialize($content),
                'meta' => array_merge($this->meta, $meta)
            ],
            'tags' => $this->tags,
            'session' => session_id() ?: null,
        ];
        
        $this->transport->send($message);
        
        $this->meta = [];
        $this->tags = [];
        
        return $this;
    }
    
    public function log($content): self
    {
        return $this->send('log', $content);
    }
    
    public function dump($content): self
    {
        return $this->send('dump', $content);
    }
    
    public function query(string $sql, array $bindings = [], ?float $time = null): self
    {
        return $this->send('query', [
            'sql' => $sql,
            'bindings' => $bindings,
            'time' => $time
        ]);
    }
    
    public function exception(\Throwable $e): self
    {
        return $this->send('exception', [
            'message' => $e->getMessage(),
            'code' => $e->getCode(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
    }
    
    public function measure(string $name, callable $callback)
    {
        $start = microtime(true);
        $memoryStart = memory_get_usage(true);
        
        $result = $callback();
        
        $duration = (microtime(true) - $start) * 1000;
        $memory = memory_get_usage(true) - $memoryStart;
        
        $this->send('measure', [
            'name' => $name,
            'duration' => $duration,
            'memory' => memory_get_usage(true)
        ]);
        
        return $result;
    }
    
    public function http(array $request, array $response): self
    {
        return $this->send('http', [
            'request' => $request,
            'response' => $response
        ]);
    }
    
    public function event(string $name, $payload): self
    {
        return $this->send('event', [
            'name' => $name,
            'data' => $payload
        ]);
    }
    
    public function label(string $label): self
    {
        $this->meta['label'] = $label;
        return $this;
    }
    
    public function color(string $color): self
    {
        $this->meta['color'] = $color;
        return $this;
    }
    
    public function red(): self { return $this->color('red'); }
    public function green(): self { return $this->color('green'); }
    public function blue(): self { return $this->color('blue'); }
    public function orange(): self { return $this->color('orange'); }
    public function yellow(): self { return $this->color('yellow'); }
    public function purple(): self { return $this->color('purple'); }
    public function gray(): self { return $this->color('gray'); }
    public function pink(): self { return $this->color('pink'); }
    
    public function large(): self
    {
        $this->meta['size'] = 'large';
        return $this;
    }
    
    public function small(): self
    {
        $this->meta['size'] = 'small';
        return $this;
    }
    
    public function tag(...$tags): self
    {
        $this->tags = array_merge($this->tags, $tags);
        return $this;
    }
}
