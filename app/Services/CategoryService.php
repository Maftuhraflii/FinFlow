<?php

namespace App\Services;

use App\Models\Category;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public const DEFAULT_INCOME_CATEGORIES = [
        ['name' => 'Gaji', 'color' => '#059669', 'icon' => 'briefcase'],
        ['name' => 'Bonus', 'color' => '#10b981', 'icon' => 'award'],
        ['name' => 'Freelance', 'color' => '#0d9488', 'icon' => 'laptop'],
        ['name' => 'Bisnis', 'color' => '#0284c7', 'icon' => 'store'],
        ['name' => 'Investasi', 'color' => '#2563eb', 'icon' => 'trending-up'],
        ['name' => 'Hadiah', 'color' => '#7c3aed', 'icon' => 'gift'],
        ['name' => 'Lainnya', 'color' => '#64748b', 'icon' => 'plus-circle'],
    ];

    public const DEFAULT_EXPENSE_CATEGORIES = [
        ['name' => 'Makanan', 'color' => '#ea580c', 'icon' => 'utensils'],
        ['name' => 'Transportasi', 'color' => '#2563eb', 'icon' => 'car'],
        ['name' => 'Belanja', 'color' => '#db2777', 'icon' => 'shopping-bag'],
        ['name' => 'Kesehatan', 'color' => '#dc2626', 'icon' => 'heart-pulse'],
        ['name' => 'Pendidikan', 'color' => '#4f46e5', 'icon' => 'graduation-cap'],
        ['name' => 'Tagihan', 'color' => '#d97706', 'icon' => 'receipt'],
        ['name' => 'Hiburan', 'color' => '#9333ea', 'icon' => 'film'],
        ['name' => 'Internet', 'color' => '#0891b2', 'icon' => 'wifi'],
        ['name' => 'Tempat tinggal', 'color' => '#0f766e', 'icon' => 'home'],
        ['name' => 'Lainnya', 'color' => '#64748b', 'icon' => 'tag'],
    ];

    public const AVAILABLE_ICONS = [
        'briefcase', 'award', 'laptop', 'store', 'trending-up', 'gift', 'plus-circle',
        'utensils', 'car', 'shopping-bag', 'heart-pulse', 'graduation-cap', 'receipt',
        'film', 'wifi', 'home', 'tag', 'coffee', 'smartphone', 'plane', 'shield',
        'book-open', 'zap', 'droplet', 'credit-card', 'coins', 'piggy-bank',
    ];

    public function provisionDefaultsForUser(User $user): void
    {
        if ($user->categories()->exists()) {
            return;
        }

        $rows = [];
        $now = now();

        foreach (self::DEFAULT_INCOME_CATEGORIES as $item) {
            $rows[] = [
                'user_id' => $user->id,
                'name' => $item['name'],
                'type' => 'income',
                'color' => $item['color'],
                'icon' => $item['icon'],
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (self::DEFAULT_EXPENSE_CATEGORIES as $item) {
            $rows[] = [
                'user_id' => $user->id,
                'name' => $item['name'],
                'type' => 'expense',
                'color' => $item['color'],
                'icon' => $item['icon'],
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Category::insert($rows);
    }

    public function create(User $user, array $data): Category
    {
        return Category::create([
            'user_id' => $user->id,
            'name' => trim((string) $data['name']),
            'type' => $data['type'],
            'color' => $data['color'] ?? '#1e3a8a',
            'icon' => $data['icon'] ?? 'tag',
            'is_default' => false,
        ]);
    }

    public function update(Category $category, array $data): Category
    {
        $newType = $data['type'] ?? $category->type;
        if ($category->type !== $newType && $category->isInUse()) {
            throw ValidationException::withMessages([
                'type' => 'Jenis kategori tidak dapat diubah karena sudah digunakan pada transaksi atau anggaran.',
            ]);
        }

        $category->update([
            'name' => trim((string) ($data['name'] ?? $category->name)),
            'type' => $newType,
            'color' => $data['color'] ?? $category->color,
            'icon' => $data['icon'] ?? $category->icon,
        ]);

        return $category;
    }

    public function delete(Category $category): void
    {
        if ($category->isInUse()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori "' . $category->name . '" sudah digunakan oleh transaksi atau anggaran sehingga tidak dapat dihapus.',
            ]);
        }

        $category->delete();
    }
}
