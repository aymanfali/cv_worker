<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileApiRequest;
use App\Http\Resources\UserResource;
use App\Services\ProfileService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProfileApiController extends Controller
{
    public function update(ProfileApiRequest $request, ProfileService $service): JsonResponse
    {
        return ApiResponse::resource(new UserResource($service->update($request->user(), $request->validated())), 'Profile updated successfully.');
    }
}
