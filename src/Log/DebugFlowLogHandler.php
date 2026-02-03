<?php

namespace DebugFlow\Log;

use Monolog\Handler\AbstractProcessingHandler;
use DebugFlow\Client\DebugFlowClient;

class DebugFlowLogHandler extends AbstractProcessingHandler
{
    protected DebugFlowClient $client;
    
    public function __construct(DebugFlowClient $client, $level = \Monolog\Logger::DEBUG)
    {
        parent::__construct($level);
        $this->client = $client;
    }
    
    protected function write(array $record): void
    {
        $logData = [
            'level' => strtolower($record['level_name']),
            'message' => $record['message'],
            'context' => $record['context'],
            'channel' => $record['channel'],
            'datetime' => $record['datetime']->format('Y-m-d H:i:s'),
            'extra' => $record['extra']
        ];
        
        $this->client->send('log', $logData, [
            'label' => '📝 Log: ' . $record['level_name']
        ]);
        
        $this->sendToLogServer($logData);
    }
    
    protected function sendToLogServer($logData)
    {
        try {
            $config = config('debugflow');
            $url = "http://{$config['host']}:{$config['port']}/api/logs";
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($logData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 1);
            curl_exec($ch);
            curl_close($ch);
        } catch (\Throwable $e) {
        }
    }
}
