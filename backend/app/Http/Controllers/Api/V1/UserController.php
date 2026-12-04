<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserSummaryResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    /**
     * Admin only: paginated user list.
     */
    public function index(IndexUserRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $users = User::query()
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(
                fn ($inner) => $inner->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%')
            ))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? IndexUserRequest::DEFAULT_PER_PAGE)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * Admin only: change another user's role.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): UserResource
    {
        $user->role = Role::from($request->validated('role'));
        $user->save();

        Log::info('user.role_changed', [
            'target_user_id' => $user->id,
            'by_user_id' => $request->user()->id,
            'role' => $user->role->value,
        ]);

        return new UserResource($user);
    }

    /**
     * Staff only: list of agents/admins for the "assign to" dropdown.
     * The staff list is small, so it is returned unpaginated.
     */
    public function staff(): AnonymousResourceCollection
    {
        Gate::authorize('listStaff', User::class);

        $staff = User::query()
            ->whereIn('role', [Role::Agent, Role::Admin])
            ->orderBy('name')
            ->get();

        return UserSummaryResource::collection($staff);
    }
}
