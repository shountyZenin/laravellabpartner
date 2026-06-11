<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateCenterRequest;
use App\Http\Requests\UpdateCenterRequest;
use App\Http\Requests\UpdateTestPricesRequest;
use App\Models\CollectionCenter;
use App\Models\CollectionCenterTestPrice;
use App\Models\Role;
use App\Models\Test;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CenterController extends Controller
{
    public function index(Request $request)
    {
        $centers = CollectionCenter::query()
            ->when($request->search, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('center_name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            }))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.centers.index', compact('centers'));
    }

    public function create()
    {
        return view('admin.centers.create');
    }

    public function store(CreateCenterRequest $request)
    {
        DB::transaction(function () use ($request) {
            $center = CollectionCenter::create($request->only([
                'center_name', 'owner_name', 'phone', 'email', 'address',
            ]) + ['plain_password' => $request->password]);

            User::create([
                'name' => $request->center_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role_id' => Role::where('name', 'collection_center')->value('id'),
                'collection_center_id' => $center->id,
                'is_active' => true,
            ]);
        });

        return redirect()->route('admin.centers.index')
            ->with('success', 'Collection center created successfully.');
    }

    public function edit(CollectionCenter $center)
    {
        return view('admin.centers.edit', compact('center'));
    }

    public function update(UpdateCenterRequest $request, CollectionCenter $center)
    {
        $center->update($request->validated() + [
            'is_active' => $request->boolean('is_active'),
        ]);

        User::where('collection_center_id', $center->id)->update([
            'email' => $request->email,
            'name' => $request->center_name,
        ]);

        return redirect()->route('admin.centers.index')
            ->with('success', 'Collection center updated successfully.');
    }

    public function destroy(CollectionCenter $center)
    {
        $center->update(['is_active' => false]);
        User::where('collection_center_id', $center->id)->update(['is_active' => false]);

        return back()->with('success', 'Collection center deactivated.');
    }

    public function prices(CollectionCenter $center)
    {
        $tests = Test::where('is_active', true)
            ->with(['category', 'centerPrices' => fn ($q) => $q->where('collection_center_id', $center->id)])
            ->orderBy('test_name')
            ->get();

        return view('admin.centers.prices', compact('center', 'tests'));
    }

    public function updatePrices(UpdateTestPricesRequest $request, CollectionCenter $center)
    {
        foreach ($request->validated('prices') as $row) {
            CollectionCenterTestPrice::updateOrCreate(
                ['collection_center_id' => $center->id, 'test_id' => $row['test_id']],
                ['center_price' => $row['center_price']]
            );
        }

        return back()->with('success', 'Test prices updated successfully.');
    }

    public function resetPassword(Request $request, CollectionCenter $center)
    {
        $request->validate(['password' => ['required', 'string', 'min:6']]);

        $center->update(['plain_password' => $request->password]);

        User::where('collection_center_id', $center->id)->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Password reset successfully.');
    }
}
