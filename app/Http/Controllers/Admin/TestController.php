<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTestRequest;
use App\Models\Category;
use App\Models\SampleType;
use App\Models\Test;
use App\Models\TubeType;
use Illuminate\Http\Request;

class TestController extends Controller
{
    public function index(Request $request)
    {
        $tests = Test::with(['category', 'sampleType', 'tubeType'])
            ->when($request->search, fn ($q, $s) => $q->where('test_name', 'like', "%{$s}%"))
            ->orderBy('test_name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.masters.tests.index', compact('tests'));
    }

    public function create()
    {
        return view('admin.masters.tests.form', [
            'test' => new Test(['is_active' => true, 'is_fasting_required' => false, 'tat_hours' => 8]),
            'categories' => Category::orderBy('name')->get(),
            'sampleTypes' => SampleType::orderBy('name')->get(),
            'tubeTypes' => TubeType::orderBy('name')->get(),
        ]);
    }

    public function store(CreateTestRequest $request)
    {
        Test::create($this->testAttributes($request));

        return redirect()->route('admin.tests.index')
            ->with('success', 'Test created successfully.');
    }

    public function edit(Test $test)
    {
        return view('admin.masters.tests.form', [
            'test' => $test,
            'categories' => Category::orderBy('name')->get(),
            'sampleTypes' => SampleType::orderBy('name')->get(),
            'tubeTypes' => TubeType::orderBy('name')->get(),
        ]);
    }

    public function update(CreateTestRequest $request, Test $test)
    {
        $test->update($this->testAttributes($request));

        return redirect()->route('admin.tests.index')
            ->with('success', 'Test updated successfully.');
    }

    public function destroy(Test $test)
    {
        $test->update(['is_active' => false]);

        return back()->with('success', 'Test deactivated.');
    }

    private function testAttributes(Request $request): array
    {
        return $request->validated() + [
            'is_fasting_required' => $request->boolean('is_fasting_required'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
