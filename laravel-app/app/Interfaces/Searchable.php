<?php

namespace App\Interfaces;

use App\Http\Requests\SearchRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

interface Searchable
{
    public function search(SearchRequest $searchRequest): AnonymousResourceCollection;

    public function formatResponse(Collection $result): AnonymousResourceCollection;
}
