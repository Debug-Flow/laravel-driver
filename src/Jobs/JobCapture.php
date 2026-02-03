<?php

namespace DebugFlow\Jobs;

use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobFailed;
use DebugFlow\Client\DebugFlowClient;

class JobCapture
{
    protected DebugFlowClient $client;
    protected array $jobs = [];
    
    public function __construct(DebugFlowClient $client)
    {
        $this->client = $client;
    }
    
    public function handleJobProcessing(JobProcessing $event)
    {
        $jobData = [
            'type' => 'processing',
            'connection' => $event->connectionName,
            'queue' => $event->job->getQueue(),
            'job_id' => $event->job->getJobId(),
            'job_name' => $event->job->getName(),
            'attempts' => $event->job->attempts(),
            'payload' => $this->extractPayload($event->job),
            'started_at' => microtime(true)
        ];
        
        $this->jobs[$event->job->getJobId()] = $jobData;
        
        $this->client->send('job', $jobData, [
            'label' => '⚙️ Job Processing'
        ])->blue();
    }
    
    public function handleJobProcessed(JobProcessed $event)
    {
        $jobId = $event->job->getJobId();
        $startTime = $this->jobs[$jobId]['started_at'] ?? microtime(true);
        
        $jobData = [
            'type' => 'processed',
            'connection' => $event->connectionName,
            'queue' => $event->job->getQueue(),
            'job_id' => $jobId,
            'job_name' => $event->job->getName(),
            'duration' => (microtime(true) - $startTime) * 1000,
            'attempts' => $event->job->attempts()
        ];
        
        $this->client->send('job', $jobData, [
            'label' => '✅ Job Completed'
        ])->green();
        
        unset($this->jobs[$jobId]);
    }
    
    public function handleJobFailed(JobFailed $event)
    {
        $jobData = [
            'type' => 'failed',
            'connection' => $event->connectionName,
            'queue' => $event->job->getQueue(),
            'job_id' => $event->job->getJobId(),
            'job_name' => $event->job->getName(),
            'exception' => [
                'message' => $event->exception->getMessage(),
                'class' => get_class($event->exception),
                'file' => $event->exception->getFile(),
                'line' => $event->exception->getLine()
            ],
            'attempts' => $event->job->attempts()
        ];
        
        $this->client->send('job', $jobData, [
            'label' => '❌ Job Failed'
        ])->red();
    }
    
    protected function extractPayload($job)
    {
        try {
            $payload = json_decode($job->getRawBody(), true);
            return $payload['data'] ?? $payload;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
