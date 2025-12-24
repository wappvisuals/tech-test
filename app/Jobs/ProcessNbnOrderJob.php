<?php

namespace App\Jobs;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Services\NbnB2BService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessNbnOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Application $application
    ) {}

    /**
     * Execute the job.
     */
    public function handle(NbnB2BService $nbnService): void
    {
        try {

            Log::info('Processing NBN order', ['application_id' => $this->application->id]);

            $response = $nbnService->order($this->application);

            if (! $response['success']) {
                throw new Exception('Order failed');
            }

            $this->application->update([
                'order_id' => $response['order_id'],
                'status'   => ApplicationStatus::Complete,
            ]);
        } catch (Exception $e) {
            $this->application->update([
                'status' => ApplicationStatus::OrderFailed,
            ]);

            Log::error('NBN order failed', [
                'application_id' => $this->application->id,
                'error'          => $e->getMessage(),
            ]);

            // No throw — prevent job failure but we can add if needed
        }
    }
}
