<?php

namespace App\Http\Controllers;

use App\DataTables\Master\UserDataTable;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request, UserDataTable $dataTable): View
    {
        $user = $request->user();
        $profileConfig = $dataTable->config([], []);
        $profileConfig['profileMode'] = true;
        $profileConfig['updateUrl'] = route('master.user.update', $user);
        $profileUser = [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'level' => $user->level,
            'struktur_perangkat_daerah_id' => $user->struktur_perangkat_daerah_id,
            'kode_wilayah' => $user->kode_wilayah,
            'bidang' => $user->bidang,
            'jabatan' => $user->jabatan,
            'ttd_url' => $user->ttd_path ? asset('storage/'.$user->ttd_path) : null,
        ];

        return view('profile.edit', [
            'user' => $user,
            'profileConfig' => $profileConfig,
            'profileUser' => $profileUser,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
