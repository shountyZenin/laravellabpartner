<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterNameRequest;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::withCount('tests')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.masters.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.masters.categories.form', ['category' => new Category]);
    }

    public function store(MasterNameRequest $request)
    {
        Category::create($request->validated());

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(Category $category)
    {
        return view('admin.masters.categories.form', compact('category'));
    }

    public function update(MasterNameRequest $request, Category $category)
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        if ($category->tests()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete category with linked tests.']);
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
