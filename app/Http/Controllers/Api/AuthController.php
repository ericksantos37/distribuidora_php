<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

#[Group('Conta')]
class AuthController extends Controller
{
    /** Criar conta (sempre com o papel "user") */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return response()->json([
            'user' => new UserResource($user),
            'token' => $user->createToken('api')->plainTextToken,
        ], 201);
    }

    /** Entrar */
    public function login(LoginRequest $request): JsonResponse
    {
        // Mesma mensagem para e-mail inexistente e senha errada, para não revelar quem tem conta.
        if (! Auth::guard('web')->validate($request->validated())) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        $user = User::where('email', $request->validated('email'))->firstOrFail();

        return response()->json([
            'user' => new UserResource($user),
            'token' => $user->createToken('api')->plainTextToken,
        ]);
    }

    /** Ver minha conta */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** Atualizar minha conta (nome, telefone e endereço) */
    public function updateMe(UpdateProfileRequest $request): UserResource
    {
        $request->user()->update($request->validated());

        return new UserResource($request->user());
    }

    /** Sair (invalida o token usado) */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
