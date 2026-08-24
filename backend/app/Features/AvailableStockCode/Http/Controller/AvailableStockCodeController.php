<?php

namespace App\Features\AvailableStockCode\Http\Controller;

use App\Features\AvailableStockCode\Contracts\AvailableStockCodeContract;
use App\Http\Controllers\Controller;
use App\Support\Observability\PerformanceTracker;
use Illuminate\Http\JsonResponse;

final class AvailableStockCodeController extends Controller
{
    public function __construct(
        private readonly AvailableStockCodeContract $repository,
    ) {}

    public function __invoke(): JsonResponse
    {
        try {
            return PerformanceTracker::measure(
                'AvailableStockCodeController@__invoke',
                fn (): JsonResponse => response()->json([
                    'items' => $this->repository->getStockCodes(),
                ]),
            );
        } catch (\Throwable $exception) {
            report($exception);

            return $this->serverError('Failed to get available stock codes.');
        }
    }
}
