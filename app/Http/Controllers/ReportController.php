<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function annual(Request $request)
    {
        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        $year = clone Carbon::now();
        if ($request->has('year')) {
            $year = Carbon::createFromDate((int)$request->year, 1, 1);
        }

        $startDate = $year->copy()->startOfYear();
        $endDate = $year->copy()->endOfYear();

        $query = Transaction::query()
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        if ($profileType === 'family' && $familyId) {
            $query->where('family_id', $familyId);
        } else {
            $query->where('user_id', $user->id)->whereNull('family_id');
        }

        $transactions = $query->get();

        // 1. Chart Data: Income vs Expense per Month
        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyData[$m] = [
                'income' => 0,
                'expense' => 0,
            ];
        }

        foreach ($transactions as $t) {
            $m = Carbon::parse($t->transaction_date)->month;
            if (in_array($t->type, ['fixed_income', 'extra_income'])) {
                $monthlyData[$m]['income'] += $t->amount;
            } else {
                $monthlyData[$m]['expense'] += $t->amount;
            }
        }

        $chartMonthly = [
            'labels' => ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
            'income' => array_column($monthlyData, 'income'),
            'expense' => array_column($monthlyData, 'expense'),
        ];

        // 2. Chart Data: Expenses by Category
        $expensesByCategory = $transactions
            ->whereIn('type', ['fixed_expense', 'extra_expense'])
            ->groupBy('category')
            ->map(function ($group, $category) {
                return [
                    'category' => $category ?: 'Sem Categoria',
                    'total' => $group->sum('amount')
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->toArray();

        return Inertia::render('Reports/Annual', [
            'currentYear' => $year->year,
            'chartMonthly' => $chartMonthly,
            'expensesByCategory' => $expensesByCategory,
        ]);
    }
}
