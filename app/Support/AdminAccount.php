<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/** Creates the first Superadmin without a publicly known password. */
class AdminAccount
{
    /** Why a password is unacceptable, or null. */
    public static function passwordProblem(?string $password): ?string
    {
        if (mb_strlen((string) $password) < config('install.minimum_password_length')) {
            return 'Password minimal '.config('install.minimum_password_length').' karakter.';
        }

        return in_array($password, config('install.public_passwords'), true) ? 'Password ini pernah dipublikasikan.' : null;
    }

    public static function create(string $email, string $password, string $name = 'Administrator'): User
    {
        if ($problem = self::passwordProblem($password)) {
            throw new InvalidArgumentException($problem);
        }
        $values = ['name' => $name, 'email' => $email, 'role' => 'superadmin', 'password' => Hash::make($password)];
        if (Schema::hasColumn('users', 'mobile_phone')) {
            $values['mobile_phone'] = '';
        }
        $user = new User;
        $user->forceFill($values)->save();

        return $user;
    }

    /** Number of Superadmins still using a password published in this repository. */
    public static function withPublicPassword(): int
    {
        return User::query()->where('role', 'superadmin')->get(['id', 'password'])
            ->filter(fn (User $user) => collect(config('install.public_passwords'))->contains(fn ($password) => password_verify($password, (string) $user->password)))
            ->count();
    }
}
