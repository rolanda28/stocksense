<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Watchlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WatchlistController extends Controller
{
    public function index(Request $request): View
    {
        return view('watchlist.index', [
            'stocks' => $request->user()->watchedStocks()->orderBy('symbol')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['stock_id' => ['required', 'integer', 'exists:stocks,id']]);

        $item = Watchlist::firstOrCreate([
            'user_id' => $request->user()->id,
            'stock_id' => $data['stock_id'],
        ]);

        $stock = Stock::find($data['stock_id']);

        return back()->with(
            $item->wasRecentlyCreated ? 'success' : 'warning',
            $item->wasRecentlyCreated
                ? "{$stock->symbol} ditambahkan ke watchlist."
                : "{$stock->symbol} sudah ada di watchlist."
        );
    }

    public function destroy(Request $request, Stock $stock): RedirectResponse
    {
        Watchlist::where('user_id', $request->user()->id)
            ->where('stock_id', $stock->id)
            ->delete();

        return back()->with('success', "{$stock->symbol} dihapus dari watchlist.");
    }
}
