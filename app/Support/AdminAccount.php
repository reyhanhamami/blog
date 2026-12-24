<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Env;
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

    /** Password for the first account, from the environment only. */
    public static function seedPassword(): ?string
    {
        return Env::get('SEED_ADMIN_PASSWORD') ?: Env::get('SEED_DEFAULT_PASSWORD');
    }

    /** Whether a seed password is still stored, also when the configuration is cached and .env is not loaded. */
    public static function seedPasswordRemains(): bool
    {
        $file = app()->environmentFilePath();

        return self::seedPassword() !== null
            || (is_readable($file) && preg_match('/^\s*SEED_(?:ADMIN|DEFAULT)_PASSWORD\s*=\s*(?!["\']{2}\s*$)[^\s#]/m', (string) file_get_contents($file)) === 1);
    }

    /** Number of accounts with CMS access that still use a password published in this repository. */
    public static function withPublicPassword(): int
    {
        return User::query()->where('role', '!=', 'reader')->get(['id', 'password'])
            ->filter(fn (User $user) => collect(config('install.public_passwords'))->contains(fn ($password) => password_verify($password, (string) $user->password)))
            ->count();
    }
}
