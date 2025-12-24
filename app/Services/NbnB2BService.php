<?php

namespace App\Services;

use App\Models\Application;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NbnB2BService
{
    public function order(Application $application, bool $forceFail = false): array
    {
        try {
            $stubPath = base_path(
                'tests/stubs/' . ($forceFail ? 'nbn-fail-response.json' : 'nbn-successful-response.json')
            );

            if (! file_exists($stubPath)) {
                throw new \RuntimeException("Stub file missing: {$stubPath}");
            }

            $stub = json_decode(file_get_contents($stubPath), true);

            // simulate failure
            if ($forceFail) {
                Log::warning('NBN API failure', [
                    'application_id' => $application->id,
                    'response' => $stub,
                ]);

                return [
                    'success' => false,
                    'message' => $stub['message'] ?? 'NBN API failure',
                ];
            }

            // simulate success
            Log::info('NBN API success', [
                'application_id' => $application->id,
                'response' => $stub,
            ]);

            return [
                'success'  => true,
                'order_id' => $stub['order_id'] ?? 'ORD-' . rand(1000, 9999),
            ];
        } catch (\Throwable $e) {
            Log::error('NBN B2B error', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed: ' . $e->getMessage(),
            ];
        }
    }
}
