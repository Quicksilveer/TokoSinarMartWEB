<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Penyedia pengguna untuk tabel `pengguna` yang dipakai bersama aplikasi kasir desktop.
 *
 * Akun buatan aplikasi desktop menyimpan password sebagai SHA-256 (64 karakter heksadesimal),
 * sedangkan akun buatan web memakai bcrypt. Keduanya diterima saat login. Hash SHA-256 tidak
 * diubah ke bcrypt agar akun tersebut tetap dapat login di aplikasi desktop.
 */
class PenggunaUserProvider extends EloquentUserProvider
{
    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $plain = $credentials['password'] ?? null;

        if (! is_string($plain)) {
            return false;
        }

        $hash = (string) $user->getAuthPassword();

        if (self::isHashDesktop($hash)) {
            return hash_equals(strtolower($hash), hash('sha256', $plain));
        }

        return $this->hasher->check($plain, $hash);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        if (self::isHashDesktop((string) $user->getAuthPassword())) {
            return;
        }

        parent::rehashPasswordIfRequired($user, $credentials, $force);
    }

    public static function isHashDesktop(string $hash): bool
    {
        return (bool) preg_match('/^[0-9a-f]{64}$/i', $hash);
    }
}
