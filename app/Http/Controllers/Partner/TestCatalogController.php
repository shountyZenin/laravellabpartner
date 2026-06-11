<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Test;

class TestCatalogController extends Controller
{
    public function index()
    {
        $tests = Test::where('is_active', true)
            ->whereHas('centerPrices', fn ($q) => $q->where('collection_center_id', auth()->user()->collection_center_id))
            ->with([
                'category',
                'sampleType',
                'tubeType',
                'centerPrices' => fn ($q) => $q->where('collection_center_id', auth()->user()->collection_center_id),
            ])
            ->orderBy('test_name')
            ->get();

        return view('partner.tests.index', compact('tests'));
    }
}
