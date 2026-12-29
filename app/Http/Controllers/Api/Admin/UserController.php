<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Admin - Usuários')]
class UserController extends Controller
{
    /** Listar usuários */
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::orderBy('name')->orderBy('id')->paginate(20));
    }

    /** Mudar o papel de um usuário */
    public function updateRole(UpdateUserRoleRequest $request, User $user): UserResource
    {
        // Evita que o único admin perca o acesso por engano.
        abort_if($user->is($request->user()), 409, 'Você não pode mudar o próprio papel.');

        $user->role = $request->enum('role', UserRole::class);
        $user->save();

        return new UserResource($user);
    }
}
