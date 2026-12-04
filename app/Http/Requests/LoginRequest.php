<?php

namespace App\Http\Requests;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public const int MAKS_PERCOBAAN = 5;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Mencoba login; hanya pengguna aktif yang boleh masuk. Dibatasi 5 percobaan per menit.
     *
     * @throws ValidationException
     */
    public function autentikasi(): void
    {
        if (RateLimiter::tooManyAttempts($this->kunciPembatas(), self::MAKS_PERCOBAAN)) {
            event(new Lockout($this));

            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($this->kunciPembatas()).' detik.',
            ]);
        }

        $kredensial = [
            'username' => $this->string('username')->toString(),
            'password' => $this->string('password')->toString(),
            'aktif' => true,
        ];

        if (! Auth::attempt($kredensial, $this->boolean('ingat'))) {
            RateLimiter::hit($this->kunciPembatas());

            throw ValidationException::withMessages([
                'username' => 'Username atau password salah, atau akunnya sudah tidak aktif.',
            ]);
        }

        RateLimiter::clear($this->kunciPembatas());
    }

    private function kunciPembatas(): string
    {
        return Str::transliterate(Str::lower($this->string('username')).'|'.$this->ip());
    }
}
