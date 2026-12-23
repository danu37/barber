<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PasswordController extends Controller
{
    /**
     * Update the authenticated admin's password.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse|JsonResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => 'Password admin berhasil diperbarui.',
            ]);
        }

        return redirect()->back()->with('success', 'Password admin berhasil diperbarui.');
    }
}
