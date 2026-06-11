<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterNameRequest;
use App\Models\SampleType;
use Illuminate\Http\Request;

class SampleTypeController extends Controller
{
    public function index(Request $request)
    {
        $sampleTypes = SampleType::withCount('tests')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.masters.sample-types.index', compact('sampleTypes'));
    }

    public function create()
    {
        return view('admin.masters.sample-types.form', ['sampleType' => new SampleType]);
    }

    public function store(MasterNameRequest $request)
    {
        SampleType::create($request->validated());

        return redirect()->route('admin.sample-types.index')
            ->with('success', 'Sample type created successfully.');
    }

    public function edit(SampleType $sampleType)
    {
        return view('admin.masters.sample-types.form', compact('sampleType'));
    }

    public function update(MasterNameRequest $request, SampleType $sampleType)
    {
        $sampleType->update($request->validated());

        return redirect()->route('admin.sample-types.index')
            ->with('success', 'Sample type updated successfully.');
    }

    public function destroy(SampleType $sampleType)
    {
        if ($sampleType->tests()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete sample type with linked tests.']);
        }

        $sampleType->delete();

        return back()->with('success', 'Sample type deleted.');
    }
}
