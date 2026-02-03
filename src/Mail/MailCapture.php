<?php

namespace DebugFlow\Mail;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use DebugFlow\Client\DebugFlowClient;

class MailCapture
{
    protected DebugFlowClient $client;
    
    public function __construct(DebugFlowClient $client)
    {
        $this->client = $client;
    }
    
    public function handleSending(MessageSending $event)
    {
        $message = $event->message;
        
        $mailData = [
            'type' => 'mail_sending',
            'to' => $this->extractAddresses($message->getTo()),
            'from' => $this->extractAddresses($message->getFrom()),
            'cc' => $this->extractAddresses($message->getCc()),
            'bcc' => $this->extractAddresses($message->getBcc()),
            'subject' => $message->getSubject(),
            'body' => $message->getBody(),
            'headers' => $this->extractHeaders($message),
        ];
        
        $this->client->send('mail', $mailData, ['label' => '📧 Outgoing Mail']);
        
        $this->sendToMailServer($mailData);
    }
    
    public function handleSent(MessageSent $event)
    {
        $message = $event->message;
        
        $mailData = [
            'type' => 'mail_sent',
            'to' => $this->extractAddresses($message->getTo()),
            'subject' => $message->getSubject(),
            'message_id' => $message->getId()
        ];
        
        $this->client->send('mail', $mailData, ['label' => '✅ Mail Sent']);
    }
    
    protected function extractAddresses($addresses)
    {
        if (!$addresses) {
            return [];
        }
        
        $result = [];
        foreach ($addresses as $address) {
            $result[] = [
                'address' => $address->getAddress(),
                'name' => $address->getName()
            ];
        }
        return $result;
    }
    
    protected function extractHeaders($message)
    {
        $headers = [];
        foreach ($message->getHeaders()->all() as $header) {
            $headers[$header->getName()] = $header->getBodyAsString();
        }
        return $headers;
    }
    
    protected function sendToMailServer($mailData)
    {
        try {
            $config = config('debugflow');
            $url = "http://{$config['host']}:{$config['port']}/api/mail";
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($mailData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 1);
            curl_exec($ch);
            curl_close($ch);
        } catch (\Throwable $e) {
        }
    }
}
