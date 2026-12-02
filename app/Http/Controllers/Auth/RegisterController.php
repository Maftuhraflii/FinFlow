<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\AccountService;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly AccountService $accountService
    ) {
    }

    public function show(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => trim((string) $request->input('name')),
                'email' => strtolower(trim((string) $request->input('email'))),
                'password' => Hash::make((string) $request->input('password')),
                'currency' => 'IDR',
                'theme_preference' => 'system',
            ]);

            $this->categoryService->provisionDefaultsForUser($user);

            $this->accountService->create($user, [
                'name' => 'Cash',
                'type' => 'cash',
                'initial_balance' => 0,
                'description' => 'Dompet tunai default',
                'status' => 'active',
                'color' => '#059669',
                'icon' => 'banknote',
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Akun berhasil dibuat! Kategori dan rekening default telah disiapkan.');
    }
}
