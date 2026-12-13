<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class AddressService
{
    public function list(User $user): Collection
    {
        return $user->addresses()->withExists('orders')->orderByDesc('is_default')->latest('id')->get();
    }

    public function save(User $user, array $data, ?Address $address = null): void
    {
        DB::transaction(function () use ($user, $data, $address): void {
            User::lockForUpdate()->findOrFail($user->id);

            $target = $address
                ? $user->addresses()->lockForUpdate()->findOrFail($address->id)
                : $user->addresses()->make();

            $target->fill($data);
            if ($target->exists && $target->isDirty(['country', 'city', 'street', 'zip']) && $target->orders()->exists()) {
                throw ValidationException::withMessages(['street' => 'This address is used by an order. Add a new address instead.']);
            }

            $others = $user->addresses()->where('is_default', true);
            if ($target->exists) {
                $others->whereKeyNot($target->id);
            }
            $target->is_default = ($data['is_default'] ?? false) || ! $others->exists();
            if ($target->is_default) {
                $others->update(['is_default' => false]);
            }
            $target->save();
        }, 3);
    }

    public function delete(User $user, Address $address): void
    {
        DB::transaction(function () use ($user, $address): void {
            User::lockForUpdate()->findOrFail($user->id);
            $target = $user->addresses()->lockForUpdate()->findOrFail($address->id);
            if ($target->orders()->exists()) {
                throw ValidationException::withMessages(['address' => 'An address used by an order cannot be removed.']);
            }

            $target->delete();
            if ($target->is_default) {
                $user->addresses()->oldest('id')->first()?->update(['is_default' => true]);
            }
        }, 3);
    }
}
