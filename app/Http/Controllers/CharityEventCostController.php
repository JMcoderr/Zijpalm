<?php

namespace App\Http\Controllers;

use App\Models\CharityEventCost;
use Illuminate\Contracts\View\View;

class CharityEventCostController extends Controller
{
    public function index(): View
    {
        $eventCosts = CharityEventCost::query()
            ->with('event:id,title')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('charity.event-costs.index', ['eventCosts' => $eventCosts]);
    }
}
