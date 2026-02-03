<?php

namespace DebugFlow\Context;

use DebugFlow\Client\DebugFlowClient;

class ContextManager
{
    protected DebugFlowClient $client;
    protected array $context = [];
    protected array $contextStack = [];
    
    public function __construct(DebugFlowClient $client)
    {
        $this->client = $client;
        $this->captureEnvironmentContext();
    }
    
    protected function captureEnvironmentContext()
    {
        $this->context = [
            'app' => [
                'name' => config('app.name'),
                'env' => config('app.env'),
                'debug' => config('app.debug'),
                'url' => config('app.url')
            ],
            'server' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'os' => PHP_OS,
                'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown'
            ],
            'request' => null,
            'user' => null
        ];
    }
    
    public function captureRequest($request)
    {
        $this->context['request'] = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'path' => $request->path(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'input' => $request->except(['password', 'password_confirmation', '_token']),
            'headers' => $request->headers->all()
        ];
        
        return $this;
    }
    
    public function captureUser($user)
    {
        if ($user) {
            $this->context['user'] = [
                'id' => $user->id ?? null,
                'email' => $user->email ?? null,
                'name' => $user->name ?? null,
                'class' => get_class($user)
            ];
        }
        
        return $this;
    }
    
    public function add(string $key, $value)
    {
        $this->context[$key] = $value;
        return $this;
    }
    
    public function get(string $key = null)
    {
        if ($key === null) {
            return $this->context;
        }
        
        return $this->context[$key] ?? null;
    }
    
    public function push(string $label)
    {
        $this->contextStack[] = [
            'label' => $label,
            'context' => $this->context,
            'timestamp' => microtime(true)
        ];
        
        return $this;
    }
    
    public function pop()
    {
        return array_pop($this->contextStack);
    }
    
    public function sendContext(string $label = 'Application Context')
    {
        $this->client->send('context', [
            'current' => $this->context,
            'stack' => $this->contextStack
        ], [
            'label' => $label
        ])->purple();
        
        return $this;
    }
    
    public function clear(string $key = null)
    {
        if ($key === null) {
            $this->context = [];
            $this->captureEnvironmentContext();
        } else {
            unset($this->context[$key]);
        }
        
        return $this;
    }
}
