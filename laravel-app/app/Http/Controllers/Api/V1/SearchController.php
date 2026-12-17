<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class SearchController extends Controller
{
    public function search(SearchRequest $searchRequest): JsonResponse
    {
        $result = new Collection;
        $enabledServices = $this->checkForEnabledServices();
        foreach ($enabledServices as $serviceName => $enabledService) {
            $serviceClass = 'App\\Services\\'.$enabledService['class'];
            $service = new $serviceClass;
            $result = $result->mergeRecursive($service->search($searchRequest));
        }

        return response()->json($result);
    }

    private function checkForEnabledServices(): array
    {
        return config('weghat-settings.enabled_services');
    }
}
