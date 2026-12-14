<?php

namespace App\Core\Users\Controllers;

use App\Core\Users\Profile\UserProfileService;
use App\Core\Users\Requests\SaveUserRequest;
use App\Core\Users\Resources\UserProfileResource;
use App\Core\Users\Resources\UserResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $query = User::query();

        $search = $data['search'] ?? null;

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return UserResource::collection(
            $query->orderBy('id')->paginate(15)
        );
    }

    public function store(SaveUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        User $user,
        UserProfileService $profileService
    ): UserProfileResource {
        return new UserProfileResource(
            $user,
            $profileService->getModuleData($user)
        );
    }

    public function update(
        SaveUserRequest $request,
        User $user
    ): UserResource {
        $user->update($request->validated());

        return new UserResource($user);
    }
}
