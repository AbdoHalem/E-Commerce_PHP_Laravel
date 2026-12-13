<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Http\Requests\DeleteAddressRequest;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addresses) {}

    public function index(Request $request): View
    {
        return view('addresses.index', ['addresses' => $this->addresses->list($request->user())]);
    }

    public function create(): View
    {
        return view('addresses.create');
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $this->addresses->save($request->user(), $request->validated());

        return to_route($request->input('return_url') === '/checkout' ? 'checkout.index' : 'addresses.index')
            ->with('success', 'Address saved.');
    }

    public function edit(Address $address): View
    {
        Gate::authorize('update', $address);

        return view('addresses.edit', ['address' => $address->loadExists('orders')]);
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        $this->addresses->save($request->user(), $request->validated(), $address);

        return to_route('addresses.index')->with('success', 'Address updated.');
    }

    public function destroy(DeleteAddressRequest $request, Address $address): RedirectResponse
    {
        $this->addresses->delete($request->user(), $address);

        return to_route('addresses.index')->with('success', 'Address deleted.');
    }
}
