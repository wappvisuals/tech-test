<?php

namespace Tests\Feature;

use App\Jobs\ProcessNbnOrderJob;
use App\Enums\ApplicationStatus;
use Tests\TestCase;
use App\Models\Application;
use App\Models\Plan;
use App\Services\NbnB2BService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Http;
use Illuminate\Console\Scheduling\Schedule;

class ProcessNbnApplicationJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_dispatches_jobs_for_nbn_order_apps()
    {
        Queue::fake();

        $app = Application::factory()->create([
            'status' => ApplicationStatus::Order,
            'plan_id' => Plan::factory()->create(['type' => 'nbn'])->id,
        ]);

        $this->artisan('nbn:process-nbn-orders')->assertExitCode(0);

        Queue::assertPushed(
            ProcessNbnOrderJob::class,
            fn($job) =>
            $job->application->is($app)
        );
    }

    public function test_scheduler_runs_nbn_command()
    {
        $schedule = app(Schedule::class);

        $events = collect($schedule->events())
            ->filter(
                fn($event) =>
                str_contains($event->command, 'nbn:process-nbn-orders')
            );

        $this->assertCount(1, $events);

        $this->assertEquals('*/5 * * * *', $events->first()->expression);
    }

    protected function makeApplication(): Application
    {
        $plan = Plan::factory()->create(['type' => 'nbn']);
        return Application::factory()->create([
            'status' => ApplicationStatus::Order,
            'plan_id' => $plan->id,
        ]);
    }

    public function test_job_updates_application_success()
    {
        $application = $this->makeApplication();

        $service = $this->createMock(NbnB2BService::class);
        $service->method('order')->willReturn([
            'success' => true,
            'order_id' => 'ORD1234'
        ]);

        (new ProcessNbnOrderJob($application))->handle($service);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::Complete,
            'order_id' => 'ORD1234',
        ]);
    }

    public function test_job_updates_application_failure()
    {
        $application = $this->makeApplication();

        $service = $this->createMock(NbnB2BService::class);
        $service->method('order')->willReturn([
            'success' => false,
            'message' => 'Invalid plan'
        ]);

        (new ProcessNbnOrderJob($application))->handle($service);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::OrderFailed,
        ]);
    }

    public function test_job_handles_exception()
    {
        $application = $this->makeApplication();

        $service = $this->createMock(NbnB2BService::class);
        $service->method('order')->willThrowException(new \Exception('Something went wrong'));

        (new ProcessNbnOrderJob($application))->handle($service);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::OrderFailed,
        ]);
    }
}
