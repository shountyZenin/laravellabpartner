@extends('layouts.app')
@section('title', 'New Booking')
@section('subtitle', 'Create a new lab order for your patient')
@section('content')
<div class="max-w-3xl">
    <form method="POST" action="{{ route('partner.bookings.store') }}">
        @csrf
        <div class="card mb-6">
            <div class="card-header">
                <h3 class="font-semibold text-slate-800">Patient Details</h3>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="form-label">Patient Name *</label>
                        <input type="text" name="patient_name" value="{{ old('patient_name') }}" required>
                    </div>
                    <div>
                        <label class="form-label">Age *</label>
                        <input type="number" name="patient_age" value="{{ old('patient_age') }}" required>
                    </div>
                    <div>
                        <label class="form-label">Gender *</label>
                        <select name="patient_gender" required>
                            <option value="">Select</option>
                            <option value="M" @selected(old('patient_gender') === 'M')>Male</option>
                            <option value="F" @selected(old('patient_gender') === 'F')>Female</option>
                            <option value="O" @selected(old('patient_gender') === 'O')>Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Phone</label>
                        <input type="text" name="patient_phone" value="{{ old('patient_phone') }}">
                    </div>
                    <div>
                        <label class="form-label">Referred By</label>
                        <input type="text" name="referred_by" value="{{ old('referred_by') }}" placeholder="Dr. Name">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-6">
            <div class="card-header">
                <h3 class="font-semibold text-slate-800">Select Tests</h3>
            </div>
            <div class="card-body">
                @error('test_ids')<p class="mb-3 text-sm text-red-600">{{ $message }}</p>@enderror
                <div class="max-h-80 space-y-2 overflow-y-auto">
                    @forelse($tests as $test)
                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4 transition hover:border-primary-200 hover:bg-primary-50/30 has-[:checked]:border-primary-300 has-[:checked]:bg-primary-50/50">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" name="test_ids[]" value="{{ $test->id }}" @checked(in_array($test->id, old('test_ids', []))) class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            <div>
                                <p class="font-medium text-slate-900">{{ $test->test_name }}</p>
                                <p class="text-xs text-slate-500">{{ $test->category->name }} &bull; TAT: {{ $test->tat_hours }}h @if($test->is_fasting_required)&bull; <span class="font-medium text-amber-600">Fasting required</span>@endif</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-primary-700">₹{{ number_format($test->centerPrices->first()->center_price, 2) }}</p>
                            <p class="text-xs text-slate-400 line-through">MRP ₹{{ number_format($test->mrp, 2) }}</p>
                        </div>
                    </label>
                    @empty
                    <p class="empty-state">No tests with configured prices. Contact admin.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="card mb-6">
            <div class="card-body">
                <label class="form-label">Notes (optional)</label>
                <textarea name="notes" rows="2">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary">Create Booking</button>
            <a href="{{ route('partner.bookings.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
