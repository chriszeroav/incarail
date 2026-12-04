<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\AccessToken;

final class AuthService
{
    public function login(string $email, string $password): LoginResult
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('Credenciales inválidas.');
        }

        if (! $user->is_active) {
            throw new AuthorizationException('El usuario está desactivado.');
        }

        $token = $user->createToken('spa')->accessToken;

        return new LoginResult($user, $token);
    }

    public function logout(User $user): void
    {
        $token = $user->token();

        if ($token instanceof AccessToken) {
            $token->revoke();
        }
    }
}
