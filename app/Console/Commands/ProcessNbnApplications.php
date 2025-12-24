<?php

namespace App\Console\Commands;

use App\Enums\ApplicationStatus;
use App\Jobs\ProcessNbnOrderJob;
use App\Models\Application;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessNbnApplications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'nbn:process-nbn-orders {--limit=50 : Maximum number of applications to process per run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch NBN applications for ordering';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $limit = (int) $this->option('limit');

        $applications = Application::query()
            ->where('status', ApplicationStatus::Order)
            ->whereHas('plan', fn($q) => $q->where('type', 'nbn'))
            ->limit($limit)
            ->get();

        if ($applications->isEmpty()) {
            $this->info('No NBN applications found for processing.');
            return Command::SUCCESS;
        }

        foreach ($applications as $application) {
            ProcessNbnOrderJob::dispatch($application);
        }

        Log::info("Dispatched {$applications->count()} NBN orders for processing.");
        $this->info("✅ Dispatched {$applications->count()} NBN orders.");

        return Command::SUCCESS;
    }
}
