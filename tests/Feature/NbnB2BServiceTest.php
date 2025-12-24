<?php

namespace Tests\Unit\Services;

use App\Models\Application;
use App\Models\Plan;
use App\Services\NbnB2BService;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class NbnB2BServiceTest extends TestCase
{
    protected function makeApplication(): Application
    {
        $plan = Plan::factory()->make(['name' => 'NBN Basic']);
        return Application::factory()->make([
            'plan' => $plan
        ]);
    }

    public function test_order_success_returns_order_id()
    {
        Log::spy();

        $service = new NbnB2BService();
        $application = $this->makeApplication();

        $result = $service->order($application, false);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('order_id', $result);
        Log::shouldHaveReceived('info')->once();
    }

    public function test_order_failure_returns_message()
    {
        Log::spy();

        $service = new NbnB2BService();
        $application = $this->makeApplication();

        $result = $service->order($application, true);

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('message', $result);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_order_missing_stub_returns_failure()
    {
        $service = new NbnB2BService();
        $application = $this->makeApplication();

        $stubPath = base_path('tests/stubs/nbn-successful-response.json');
        rename($stubPath, $stubPath . '.bak');

        $result = $service->order($application, false);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Stub file missing', $result['message']);

        rename($stubPath . '.bak', $stubPath);
    }
}
