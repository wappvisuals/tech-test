<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Enums\ApplicationStatus;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'application_id' => $this->id,
            'customer_name' => $this->customer->full_name,
            'address' => $this->full_address,
            'plan_type' => $this->plan->type,
            'plan_name' => $this->plan->name,
            'state' => $this->state,
            'plan_monthly_cost' => number_format($this->plan->monthly_cost / 100, 2),
            'status' => $this->status,
            'order_id' => $this->when(
                $this->status === ApplicationStatus::Complete,
                $this->order_id
            ),
        ];
    }
}
