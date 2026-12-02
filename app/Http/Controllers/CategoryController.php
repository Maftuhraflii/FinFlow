<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $categories = Category::forUser($user->id)
            ->withCount(['transactions', 'budgets'])
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'incomeCategories' => $categories->where('type', 'income'),
            'expenseCategories' => $categories->where('type', 'expense'),
            'availableIcons' => CategoryService::AVAILABLE_ICONS,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        $category = $this->categoryService->create($request->user(), $request->validated());

        return back()->with('success', 'Kategori "' . $category->name . '" berhasil ditambahkan.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $updated = $this->categoryService->update($category, $request->validated());

        return back()->with('success', 'Kategori "' . $updated->name . '" berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $name = $category->name;
        $this->categoryService->delete($category);

        return back()->with('success', 'Kategori "' . $name . '" berhasil dihapus.');
    }
}
