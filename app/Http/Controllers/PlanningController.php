<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Goal;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PlanningController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        $month = $request->query('month', date('n'));
        $year = $request->query('year', date('Y'));
        
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        // Query scope variables
        $userId = $user->id;

        if ($profileType === 'family' && $familyId) {
            $budgets = Budget::where('family_id', $familyId)->get();
            $goals = Goal::where('family_id', $familyId)->get();
            
            // Get spent amounts for budgets
            $spentByCategory = Transaction::where('family_id', $familyId)
                ->whereIn('type', ['fixed_expense', 'extra_expense'])
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->groupBy('category')
                ->selectRaw('category, sum(amount) as total_spent')
                ->pluck('total_spent', 'category');

        } else {
            $budgets = Budget::where('user_id', $userId)->whereNull('family_id')->get();
            $goals = Goal::where('user_id', $userId)->whereNull('family_id')->get();
            
            // Get spent amounts for budgets
            $spentByCategory = Transaction::where('user_id', $userId)
                ->whereNull('family_id')
                ->whereIn('type', ['fixed_expense', 'extra_expense'])
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->groupBy('category')
                ->selectRaw('category, sum(amount) as total_spent')
                ->pluck('total_spent', 'category');
        }

        // Map spent amounts into budgets
        $budgets = $budgets->map(function ($budget) use ($spentByCategory) {
            $spent = $spentByCategory[$budget->category] ?? 0;
            return [
                'id' => $budget->id,
                'category' => $budget->category,
                'amount' => (float) $budget->amount,
                'spent' => (float) $spent,
                'percentage' => $budget->amount > 0 ? min(100, ($spent / $budget->amount) * 100) : 0,
            ];
        });

        // Get available categories for budgets
        if ($profileType === 'family' && $familyId) {
            $categories = Transaction::where('family_id', $familyId)
                ->whereNotNull('category')->where('category', '!=', '')
                ->distinct()->pluck('category')->toArray();
        } else {
            $categories = Transaction::where('user_id', $userId)->whereNull('family_id')
                ->whereNotNull('category')->where('category', '!=', '')
                ->distinct()->pluck('category')->toArray();
        }

        return Inertia::render('Planning/Index', [
            'budgets' => $budgets,
            'goals' => $goals,
            'categories' => $categories,
            'currentMonth' => (int) $month,
            'currentYear' => (int) $year,
        ]);
    }

    public function storeBudget(Request $request)
    {
        $request->validate([
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');
        $userId = $request->user()->id;

        Budget::updateOrCreate(
            [
                'user_id' => $profileType === 'personal' ? $userId : null,
                'family_id' => $profileType === 'family' ? $familyId : null,
                'category' => $request->category,
            ],
            ['amount' => $request->amount]
        );

        return back()->with('message', 'Orçamento salvo!');
    }

    public function destroyBudget(Budget $budget)
    {
        $this->authorizeAccess($budget);
        $budget->delete();
        return back()->with('message', 'Orçamento removido!');
    }

    public function storeGoal(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'target_amount' => 'required|numeric|min:0.01',
            'current_amount' => 'nullable|numeric|min:0',
            'deadline' => 'nullable|date',
            'color' => 'nullable|string',
        ]);

        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        Goal::create([
            'user_id' => $profileType === 'personal' ? $request->user()->id : null,
            'family_id' => $profileType === 'family' ? $familyId : null,
            'name' => $request->name,
            'target_amount' => $request->target_amount,
            'current_amount' => $request->current_amount ?? 0,
            'deadline' => $request->deadline,
            'color' => $request->color ?? '#6366f1', // default indigo
        ]);

        return back()->with('message', 'Meta criada!');
    }

    public function updateGoal(Request $request, Goal $goal)
    {
        $this->authorizeAccess($goal);

        $request->validate([
            'name' => 'required|string|max:255',
            'target_amount' => 'required|numeric|min:0.01',
            'current_amount' => 'required|numeric|min:0',
            'deadline' => 'nullable|date',
            'color' => 'nullable|string',
        ]);

        $goal->update($request->all());

        return back()->with('message', 'Meta atualizada!');
    }

    public function destroyGoal(Goal $goal)
    {
        $this->authorizeAccess($goal);
        $goal->delete();
        return back()->with('message', 'Meta excluída!');
    }

    public function addFundsGoal(Request $request, Goal $goal)
    {
        $this->authorizeAccess($goal);

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
        ]);

        $goal->increment('current_amount', $request->amount);

        return back()->with('message', 'Valor adicionado à meta!');
    }

    private function authorizeAccess($model)
    {
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');
        $userId = auth()->id();

        if ($profileType === 'family') {
            if ($model->family_id !== $familyId) abort(403);
        } else {
            if ($model->user_id !== $userId || $model->family_id !== null) abort(403);
        }
    }
}
