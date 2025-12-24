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
        // return 
    }
}
