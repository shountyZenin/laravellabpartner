<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterNameRequest;
use App\Models\TubeType;
use Illuminate\Http\Request;

class TubeTypeController extends Controller
{
    public function index(Request $request)
    {
        $tubeTypes = TubeType::withCount('tests')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.masters.tube-types.index', compact('tubeTypes'));
    }

    public function create()
    {
        return view('admin.masters.tube-types.form', ['tubeType' => new TubeType]);
    }

    public function store(MasterNameRequest $request)
    {
        TubeType::create($request->validated());

        return redirect()->route('admin.tube-types.index')
            ->with('success', 'Tube type created successfully.');
    }

    public function edit(TubeType $tubeType)
    {
        return view('admin.masters.tube-types.form', compact('tubeType'));
    }

    public function update(MasterNameRequest $request, TubeType $tubeType)
    {
        $tubeType->update($request->validated());

        return redirect()->route('admin.tube-types.index')
            ->with('success', 'Tube type updated successfully.');
    }

    public function destroy(TubeType $tubeType)
    {
        if ($tubeType->tests()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete tube type with linked tests.']);
        }

        $tubeType->delete();

        return back()->with('success', 'Tube type deleted.');
    }
}
