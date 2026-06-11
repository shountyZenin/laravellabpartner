@extends('layouts.app')
@section('title', $test->exists ? 'Edit Test' : 'Add Test')
@section('content')
<div class="max-w-xl">
    <form method="POST" action="{{ $test->exists ? route('admin.tests.update', $test) : route('admin.tests.store') }}" class="bg-white rounded-lg border p-6 space-y-4">
        @csrf @if($test->exists) @method('PUT') @endif
        <div><label class="block text-sm font-medium mb-1">Test Name</label><input name="test_name" value="{{ old('test_name', $test->test_name) }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Category</label><select name="category_id" required class="w-full border rounded px-3 py-2">@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $test->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label class="block text-sm font-medium mb-1">MRP (₹)</label><input type="number" step="0.01" name="mrp" value="{{ old('mrp', $test->mrp) }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Sample Type</label><select name="sample_type_id" required class="w-full border rounded px-3 py-2">@foreach($sampleTypes as $s)<option value="{{ $s->id }}" @selected(old('sample_type_id', $test->sample_type_id) == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div><label class="block text-sm font-medium mb-1">Tube Type</label><select name="tube_type_id" required class="w-full border rounded px-3 py-2">@foreach($tubeTypes as $t)<option value="{{ $t->id }}" @selected(old('tube_type_id', $test->tube_type_id) == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
        <div><label class="block text-sm font-medium mb-1">TAT (hours)</label><input type="number" name="tat_hours" value="{{ old('tat_hours', $test->tat_hours) }}" required class="w-full border rounded px-3 py-2"></div>
        <div class="flex items-center gap-2"><input type="checkbox" name="is_fasting_required" value="1" @checked(old('is_fasting_required', $test->is_fasting_required)) id="fasting"><label for="fasting">Fasting required</label></div>
        <div class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $test->is_active ?? true)) id="active"><label for="active">Active</label></div>
        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded">Save</button>
        <a href="{{ route('admin.tests.index') }}" class="ml-2 px-6 py-2 border rounded">Cancel</a>
    </form>
</div>
@endsection
