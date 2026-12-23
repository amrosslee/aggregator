<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Flights\Services\SearchAggregator;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\FlightOfferResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchController extends Controller
{
    public function __construct(private readonly SearchAggregator $aggregator) {}

    public function search(SearchRequest $request): AnonymousResourceCollection
    {
        return FlightOfferResource::collection(
            $this->aggregator->search($request->toCriteria())->all()
        );
    }
}
