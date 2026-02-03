<?php

namespace DebugFlow\Transport;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class HttpTransport
{
    protected Client $client;
    protected string $endpoint;
    protected bool $logFailures;
    
    public function __construct(string $host, int $port, float $timeout = 1.0, bool $logFailures = false)
    {
        $this->endpoint = "http://{$host}:{$port}/api/messages";
        $this->logFailures = $logFailures;
        
        $this->client = new Client([
            'timeout' => $timeout,
            'connect_timeout' => 0.5,
            'http_errors' => false,
        ]);
    }
    
    public function send(array $message): void
    {
        try {
            $this->client->post($this->endpoint, [
                'json' => $message,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ]
            ]);
        } catch (RequestException $e) {
            if ($this->logFailures && function_exists('logger')) {
                logger()->debug('DebugFlow failed to send message', [
                    'error' => $e->getMessage()
                ]);
            }
        } catch (\Throwable $e) {
            if ($this->logFailures && function_exists('logger')) {
                logger()->debug('DebugFlow transport error', [
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
}
