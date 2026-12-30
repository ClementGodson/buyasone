<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const CONTACT_PHONE_PATTERN = '/\A\+[1-9][0-9]{7,14}\z/';

    public function hasValidContactPhone(): bool
    {
        return is_string($this->contact_phone) && preg_match(self::CONTACT_PHONE_PATTERN, $this->contact_phone) === 1;
    }

    public function displayName(): ?string
    {
        $name = trim($this->name);

        if ($name === '' || ($this->google_id && $name === $this->username && preg_match('/^user_[a-z0-9]+$/i', $name))) {
            return null;
        }

        return $name;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
