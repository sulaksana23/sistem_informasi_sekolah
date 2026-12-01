<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\Profile\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('profile/pages/ProfileIndex', ProfileService::page($request->user()));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        ProfileService::updateProfile($request->user(), $request->validated('name'), $request->validated('email'));

        return to_route('profile.index')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        ProfileService::updatePassword($request->user(), $request->validated('password'));

        return to_route('profile.index')->with('success', 'Kata sandi berhasil diganti.');
    }
}
