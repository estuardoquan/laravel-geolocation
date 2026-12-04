<?php

namespace EQ\Laravel\Geolocation\Http\Controllers\Settings;

use EQ\Laravel\Geolocation\Http\Controllers\Controller;
use EQ\Laravel\Geolocation\Http\Requests\Settings\AddressStoreRequest;
use Inertia\Inertia;
use Inertia\Response;


class AddressController extends Controller
{
    /**
     * Show the user's addresses settings page.
     */
    public function render(): Response
    {
        return Inertia::render('settings/Addresses');
    }

    public function store(AddressStoreRequest $request)
    {
        $address = new (config('geolocation.models.address'))($request->validated());

        $address->owner()->associate($request->user());

        $address->save();


        // return response('lol');
    }
}
