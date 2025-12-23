<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use Tests\TestCase;
use App\Models\User;
use App\Models\Application;
use App\Models\Plan;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ApplicationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_applications_with_required_fields()
    {
        $user = User::factory()->create();
        $plan = Plan::factory()->create(['type' => 'nbn', 'monthly_cost' => 10000]);
        $customer = Customer::factory()->create([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
        ]);

        Application::factory()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/applications');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'application_id',
                    'customer_name',
                    'address',
                    'plan_type',
                    'plan_name',
                    'state',
                    'plan_monthly_cost',
                ]]
            ])
            ->assertJsonFragment([
                'customer_name' => 'Jane Doe',
                'plan_monthly_cost' => '100.00',
            ]);
    }

    public function test_applications_are_paginated()
    {
        Application::factory()->count(20)->create();

        $response = $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/applications');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'links' => ['first', 'last', 'prev', 'next'],
                'meta'  => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total'],
            ])
            ->assertJsonCount(10, 'data'); // default pagination size
    }

    public function test_it_can_filter_by_plan_type()
    {
        $user = User::factory()->create();

        Application::factory()->create([
            'plan_id' => Plan::factory()->create(['type' => 'nbn'])->id,
        ]);

        Application::factory()->create([
            'plan_id' => Plan::factory()->create(['type' => 'mobile'])->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/applications?plan_type=nbn');

        $response->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_order_id_hidden_when_not_complete()
    {
        $app = Application::factory()->create([
            'status' => ApplicationStatus::Order,
            'order_id' => 'ABC123',
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/applications');

        $response->assertOk()
            ->assertJsonMissing(['order_id' => 'ABC123']);
    }
}
