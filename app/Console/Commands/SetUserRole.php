<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SetUserRole extends Command
{
    protected $signature = 'user:role {email : E-mail de uma conta já criada} {role : user, employee ou admin}';

    protected $description = 'Define o papel de um usuário (use para criar o primeiro admin)';

    public function handle(): int
    {
        $role = UserRole::tryFrom($this->argument('role'));
        $user = User::where('email', Str::lower($this->argument('email')))->first();

        if (! $role || ! $user) {
            $this->error($role ? 'Usuário não encontrado.' : 'Papel inválido. Use user, employee ou admin.');

            return self::FAILURE;
        }

        $user->role = $role;
        $user->save();

        $this->info("{$user->email} agora é {$role->value}.");

        return self::SUCCESS;
    }
}
