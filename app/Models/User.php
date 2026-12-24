<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'phone', 'address', 'addresses', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'is_admin' => 'boolean',
            'address' => 'array',
            'addresses' => 'array',
        ];
    }

    /** "Priya Raman" → "PR", "Priya" → "P" (shown in the header and bottom bar). */
    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = $parts[0] ?? '';
        $last = count($parts) > 1 ? end($parts) : '';

        return mb_strtoupper(mb_substr($first, 0, 1).mb_substr($last, 0, 1)) ?: '?';
    }

    /** Most saved delivery addresses a customer can keep. */
    public const MAX_ADDRESSES = 10;

    /** Address fields that make up one delivery address. */
    public const ADDRESS_FIELDS = ['label', 'full_name', 'phone', 'line1', 'line2', 'city', 'state', 'postcode'];

    /**
     * Saved delivery addresses, default first. Each has an "id".
     * Accounts saved before multiple addresses existed fall back to their single address.
     *
     * @return list<array<string, string|null>>
     */
    public function savedAddresses(): array
    {
        $list = array_values(array_filter((array) $this->addresses, fn ($a) => is_array($a) && ! empty($a['id'])));
        if ($list === [] && ! empty($this->address['line1'])) {
            $list = [['id' => 'default'] + $this->address];
        }

        return $list;
    }

    /** Save the list (default first) and keep users.address in step with the default. */
    public function storeAddresses(array $list): void
    {
        $list = array_values($list);
        $default = $list[0] ?? null;
        $this->update([
            'addresses' => $list ?: null,
            'address' => $default ? collect($default)->except('id')->all() : null,
        ]);
    }

    /** Is this the same place as a saved address (ignoring case and spacing)? */
    public static function sameAddress(array $a, array $b): bool
    {
        $norm = fn (array $x) => collect(['full_name', 'phone', 'line1', 'line2', 'city', 'state', 'postcode'])
            ->map(fn ($f) => Str::lower(preg_replace('/\s+/', ' ', trim((string) ($x[$f] ?? '')))))->all();

        return $norm($a) === $norm($b);
    }

    /**
     * Remember an address used at checkout: an existing match becomes the default,
     * a new one is added as the default (the oldest extra is dropped at the limit).
     */
    public function rememberAddress(array $address): void
    {
        $list = $this->savedAddresses();
        $index = collect($list)->search(fn ($saved) => self::sameAddress($saved, $address));

        if ($index !== false) {
            $entry = $list[$index];
            unset($list[$index]);
        } else {
            $entry = ['id' => Str::lower(Str::random(10))] + collect($address)->only(self::ADDRESS_FIELDS)->all();
        }

        $list = array_slice(array_merge([$entry], array_values($list)), 0, self::MAX_ADDRESSES);
        $this->storeAddresses($list);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }
}
