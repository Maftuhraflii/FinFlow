<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Category::query()
            ->forUser($request->user()->id)
            ->withCount(['transactions', 'budgets']);

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('type') && array_key_exists((string) $request->query('type'), Category::TYPES)) {
            $query->where('type', $request->query('type'));
        }

        $sortBy = (string) $request->query('sort_by', 'name');
        if (!in_array($sortBy, ['name', 'type', 'created_at'], true)) {
            $sortBy = 'name';
        }

        $sortDir = strtolower((string) $request->query('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = min(max((int) $request->query('per_page', 50), 1), 100);

        $categories = $query
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $categories->getCollection()->transform(function (Category $category) {
            $category->setAttribute(
                'is_in_use',
                $category->transactions_count > 0 || $category->budgets_count > 0
            );

            return $category;
        });

        return response()->json([
            'success' => true,
            'message' => 'Data kategori berhasil diambil.',
            'data' => $categories,
        ]);
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $this->authorize('create', Category::class);

        $category = $this->categoryService->create($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => $category,
        ], 201);
    }

    public function show(Request $request, Category $category): JsonResponse
    {
        $this->ensureOwnership($request, $category);

        $category->loadCount(['transactions', 'budgets']);
        $category->setAttribute(
            'is_in_use',
            $category->transactions_count > 0 || $category->budgets_count > 0
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail kategori berhasil diambil.',
            'data' => $category,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $this->ensureOwnership($request, $category);
        $this->authorize('update', $category);

        $updated = $this->categoryService->update($category, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->ensureOwnership($request, $category);
        $this->authorize('delete', $category);

        $this->categoryService->delete($category);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus.',
        ]);
    }

    private function ensureOwnership(Request $request, Category $category): void
    {
        abort_unless(
            (int) $category->user_id === (int) $request->user()->id,
            404,
            'Kategori tidak ditemukan.'
        );
    }
}
