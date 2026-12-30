<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $request->user()->update(['name' => $data['name']]);

        return redirect()->route('profile.edit')->with('status', 'Display name updated.');
    }

    public function updateContact(Request $request): RedirectResponse
    {
        abort_unless($request->user()->account_type === 'vendor', 403);
        $data = $request->validate(['contact_phone' => ['nullable', 'string', 'regex:'.User::CONTACT_PHONE_PATTERN], 'show_call' => ['sometimes', 'boolean'], 'show_whatsapp' => ['sometimes', 'boolean']]);
        if (($request->boolean('show_call') || $request->boolean('show_whatsapp')) && empty($data['contact_phone'])) {
            throw ValidationException::withMessages(['contact_phone' => 'Enter an international phone number before enabling contact.']);
        }
        $user = $request->user();
        $user->contact_phone = $data['contact_phone'] ?? null;
        $user->show_call = $request->boolean('show_call');
        $user->show_whatsapp = $request->boolean('show_whatsapp');
        $user->save();

        return redirect()->route('profile.edit')->with('status', 'Contact preferences updated.');
    }
}
