<?php

namespace App\Http\Controllers;

use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $limit = $request->limit ?? 10;
        $applications = Application::query()
            ->with(['customer', 'plan'])
            ->when($request->plan_type, function ($query) use ($request) {
                $query->whereHas(
                    'plan',
                    fn($q) =>
                    $q->where('type', $request->plan_type)
                );
            })
            ->orderBy('created_at') // oldest first
            ->paginate($limit);

        return ApplicationResource::collection($applications);
    }
}
