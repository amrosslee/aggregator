<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ListAllFlightsController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        /**
         * Service to request data
         * Service to determine what are the used APIs from the API providers
         */
        return response()->json(['message' => 'DONE']);
    }
}
