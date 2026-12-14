<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\UserAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAddress($request);
        $user = $request->user();

        DB::transaction(function () use ($user, $validated) {
            $isFirstAddress = ! $user->addresses()->exists();
            $makePrimary = $isFirstAddress || ! empty($validated['is_primary']);

            if ($makePrimary) {
                $user->addresses()->update(['is_primary' => false]);
            }

            $user->addresses()->create([
                ...$validated,
                'is_primary' => $makePrimary,
            ]);
        });

        return redirect()->route('account')
            ->with('success', 'Alamat pengiriman berhasil ditambahkan.')
            ->with('account_section', 'addresses');
    }

    public function edit(Request $request, UserAddress $address): View
    {
        $this->ensureOwned($request, $address);

        return view('account.addresses.edit', ['address' => $address]);
    }

    public function update(Request $request, UserAddress $address): RedirectResponse
    {
        $this->ensureOwned($request, $address);
        $validated = $this->validateAddress($request);

        DB::transaction(function () use ($address, $validated) {
            $makePrimary = ! empty($validated['is_primary']);
            $wasPrimary = (bool) $address->is_primary;

            if ($makePrimary && ! $wasPrimary) {
                UserAddress::query()
                    ->where('user_id', $address->user_id)
                    ->whereKeyNot($address->id)
                    ->update(['is_primary' => false]);
            }

            $address->update([
                ...$validated,
                'is_primary' => $makePrimary,
            ]);

            // Pelanggan harus selalu memiliki satu alamat utama bila punya alamat.
            if (! $makePrimary && $wasPrimary) {
                $nextPrimary = UserAddress::query()
                    ->where('user_id', $address->user_id)
                    ->whereKeyNot($address->id)
                    ->oldest('id')
                    ->first();

                $nextPrimary?->update(['is_primary' => true]);
            }
        });

        return redirect()->route('account')
            ->with('success', 'Alamat pengiriman berhasil diperbarui.')
            ->with('account_section', 'addresses');
    }

    public function destroy(Request $request, UserAddress $address): RedirectResponse
    {
        $this->ensureOwned($request, $address);
        $wasPrimary = (bool) $address->is_primary;
        $userId = $address->user_id;

        DB::transaction(function () use ($address, $wasPrimary, $userId) {
            $address->delete();

            if ($wasPrimary) {
                $nextPrimary = UserAddress::query()
                    ->where('user_id', $userId)
                    ->oldest('id')
                    ->first();

                $nextPrimary?->update(['is_primary' => true]);
            }
        });

        return redirect()->route('account')
            ->with('success', 'Alamat pengiriman berhasil dihapus.')
            ->with('account_section', 'addresses');
    }

    public function makePrimary(Request $request, UserAddress $address): RedirectResponse
    {
        $this->ensureOwned($request, $address);

        DB::transaction(function () use ($address) {
            UserAddress::query()
                ->where('user_id', $address->user_id)
                ->whereKeyNot($address->id)
                ->update(['is_primary' => false]);

            $address->update(['is_primary' => true]);
        });

        return redirect()->route('account')
            ->with('success', 'Alamat utama berhasil diubah.')
            ->with('account_section', 'addresses');
    }

    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'province' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'village' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'address_line' => ['required', 'string', 'max:1000'],
            'is_primary' => ['nullable', 'boolean'],
        ]);
    }

    private function ensureOwned(Request $request, UserAddress $address): void
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 404);
    }
}
