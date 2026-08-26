<?php

namespace App\Http\Controllers;

use App\Models\CreditCard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class CreditCardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        $query = CreditCard::query();
        if ($profileType === 'family' && $familyId) {
            $query->where('family_id', $familyId);
        } else {
            $query->where('user_id', $user->id)->whereNull('family_id');
        }

        $cards = $query->with('transactions')->get()->map(function ($card) {
            $currentDate = Carbon::now();
            $usedLimit = $card->transactions()
                ->where('type', 'extra_expense')
                ->whereMonth('transaction_date', '>=', $currentDate->month)
                ->whereYear('transaction_date', '>=', $currentDate->year)
                ->sum('amount');
            
            return [
                'id' => $card->id,
                'name' => $card->name,
                'limit' => $card->limit,
                'used_limit' => $usedLimit,
                'closing_day' => $card->closing_day,
                'due_day' => $card->due_day,
                'color' => $card->color,
            ];
        });

        return Inertia::render('CreditCards/Index', [
            'cards' => $cards,
        ]);
    }

    public function invoice(Request $request, CreditCard $creditCard)
    {
        $month = $request->query('month', date('n'));
        $year = $request->query('year', date('Y'));

        // Transações que caem no vencimento deste mês
        $transactions = $creditCard->transactions()
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->orderBy('transaction_date', 'desc')
            ->get();
        
        $total = $transactions->where('type', 'extra_expense')->sum('amount') 
               - $transactions->where('type', 'extra_income')->sum('amount');

        return Inertia::render('CreditCards/Invoice', [
            'card' => $creditCard,
            'transactions' => $transactions,
            'total' => $total,
            'currentMonth' => (int) $month,
            'currentYear' => (int) $year,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'limit' => 'required|numeric|min:0',
            'closing_day' => 'required|integer|min:1|max:31',
            'due_day' => 'required|integer|min:1|max:31',
            'color' => 'nullable|string|max:20',
        ]);

        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        CreditCard::create([
            'user_id' => $request->user()->id,
            'family_id' => ($profileType === 'family') ? $familyId : null,
            'name' => $request->name,
            'limit' => $request->limit,
            'closing_day' => $request->closing_day,
            'due_day' => $request->due_day,
            'color' => $request->color ?? '#6366f1',
        ]);

        return redirect()->back()->with('message', 'Cartão adicionado com sucesso!');
    }

    public function update(Request $request, CreditCard $creditCard)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'limit' => 'required|numeric|min:0',
            'closing_day' => 'required|integer|min:1|max:31',
            'due_day' => 'required|integer|min:1|max:31',
            'color' => 'nullable|string|max:20',
        ]);

        $creditCard->update($request->only(['name', 'limit', 'closing_day', 'due_day', 'color']));

        return redirect()->back()->with('message', 'Cartão atualizado com sucesso!');
    }

    public function destroy(CreditCard $creditCard)
    {
        $creditCard->delete();
        return redirect()->back()->with('message', 'Cartão removido com sucesso!');
    }
}
