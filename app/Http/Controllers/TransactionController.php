<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\CreditCard;
use Illuminate\Http\Request;
use Inertia\Inertia;

use Carbon\Carbon;

class TransactionController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        $month = $request->query('month', date('n'));
        $year = $request->query('year', date('Y'));

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        // Personal Stats (if personal profile)
        $personalStats = null;
        if ($profileType === 'personal') {
            $personalTransactions = $this->getTransactionsQuery($user->id, null, $startDate, $endDate)->get();
            $personalStats = $this->calculateStats($personalTransactions);
        }

        // Family Stats (if family profile)
        $familyStats = null;
        if ($profileType === 'family' && $familyId) {
            $familyTransactions = $this->getTransactionsQuery(null, $familyId, $startDate, $endDate)->get();
            $familyStats = $this->calculateStats($familyTransactions);
            
            // Add categorization for family
            $familyStats['categories'] = $familyTransactions
                ->whereIn('type', ['fixed_expense', 'extra_expense'])
                ->groupBy('category')
                ->map(function ($group, $category) {
                    return [
                        'name' => $category ?: 'Sem Categoria',
                        'amount' => $group->sum('amount')
                    ];
                })->values()->toArray();
        }

        return Inertia::render('Dashboard', [
            'personal' => $personalStats,
            'family' => $familyStats,
            'activeProfileType' => $profileType,
            'currentMonth' => (int) $month,
            'currentYear' => (int) $year,
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        $month = $request->query('month', date('n'));
        $year = $request->query('year', date('Y'));

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        if ($profileType === 'family' && $familyId) {
            $query = $this->getTransactionsQuery(null, $familyId, $startDate, $endDate);
            $categories = Transaction::where('family_id', $familyId)
                ->whereNotNull('category')->where('category', '!=', '')
                ->distinct()->pluck('category')->toArray();
        } else {
            $query = $this->getTransactionsQuery($user->id, null, $startDate, $endDate);
            $categories = Transaction::where('user_id', $user->id)->whereNull('family_id')
                ->whereNotNull('category')->where('category', '!=', '')
                ->distinct()->pluck('category')->toArray();
        }

        $transactions = $query->with('user')->orderBy('transaction_date', 'desc')->get();
        
        $creditCardsQuery = CreditCard::query();
        if ($profileType === 'family' && $familyId) {
            $creditCardsQuery->where('family_id', $familyId);
        } else {
            $creditCardsQuery->where('user_id', $user->id)->whereNull('family_id');
        }
        $creditCards = $creditCardsQuery->get();

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'categories' => $categories,
            'creditCards' => $creditCards,
            'currentMonth' => (int) $month,
            'currentYear' => (int) $year,
        ]);
    }

    public function export(Request $request)
    {
        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        $month = $request->query('month', date('n'));
        $year = $request->query('year', date('Y'));

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        if ($profileType === 'family' && $familyId) {
            $query = $this->getTransactionsQuery(null, $familyId, $startDate, $endDate);
        } else {
            $query = $this->getTransactionsQuery($user->id, null, $startDate, $endDate);
        }

        $transactions = $query->with('user')->orderBy('transaction_date', 'desc')->get();

        $csvFileName = "lancamentos_{$month}_{$year}.csv";
        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$csvFileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($transactions) {
            $handle = fopen('php://output', 'w');
            // Add BOM to fix UTF-8 in Excel
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['Data', 'Descricao', 'Categoria', 'Tipo', 'Valor', 'Responsavel'], ';');

            foreach ($transactions as $transaction) {
                $typeLabel = match($transaction->type) {
                    'fixed_income' => 'Renda Fixa',
                    'fixed_expense' => 'Gasto Fixo',
                    'extra_income' => 'Renda Extra',
                    'extra_expense' => 'Gasto Extra',
                    default => $transaction->type
                };

                $amount = number_format($transaction->amount, 2, ',', '');

                fputcsv($handle, [
                    Carbon::parse($transaction->transaction_date)->format('d/m/Y'),
                    $transaction->description,
                    $transaction->category ?: 'Sem Categoria',
                    $typeLabel,
                    $amount,
                    $transaction->user->name
                ], ';');
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getTransactionsQuery($userId, $familyId, $startDate, $endDate)
    {
        $query = Transaction::query();

        if ($familyId) {
            $query->where('family_id', $familyId);
        } else {
            $query->where('user_id', $userId)->whereNull('family_id');
        }

        return $query->where(function ($q) use ($startDate, $endDate) {
            // Extra (only inside this specific month)
            $q->where(function ($q2) use ($startDate, $endDate) {
                $q2->whereIn('type', ['extra_income', 'extra_expense'])
                   ->whereBetween('transaction_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            })
            // Fixed (starting before/during this month AND (no end_date OR ending after/during this month))
            ->orWhere(function ($q2) use ($startDate, $endDate) {
                $q2->whereIn('type', ['fixed_income', 'fixed_expense'])
                   ->where('transaction_date', '<=', $endDate->format('Y-m-d'))
                   ->where(function ($q3) use ($startDate) {
                       $q3->whereNull('end_date')
                          ->orWhere('end_date', '>=', $startDate->format('Y-m-d'));
                   });
            });
        });
    }

    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required|in:fixed_income,fixed_expense,extra_income,extra_expense',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'transaction_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:transaction_date',
            'credit_card_id' => 'nullable|exists:credit_cards,id',
            'installments' => 'nullable|integer|min:1|max:72',
        ]);

        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        $familyIdToSave = ($profileType === 'family') ? $familyId : null;
        
        $category = $request->category;
        if (empty($category)) {
            $category = $this->autoCategorize($request->description, $request->type, $user->id, $familyIdToSave);
        }

        // Installment Logic
        if ($request->credit_card_id && $request->installments > 1) {
            $card = CreditCard::find($request->credit_card_id);
            $totalAmount = $request->amount;
            $installmentAmount = round($totalAmount / $request->installments, 2);
            $baseDate = Carbon::parse($request->transaction_date);

            for ($i = 1; $i <= $request->installments; $i++) {
                $invoiceDate = $baseDate->copy();
                
                // First installment logic based on closing day
                if ($i === 1) {
                    if ($invoiceDate->day > $card->closing_day) {
                        $invoiceDate->addMonth();
                    }
                } else {
                    $invoiceDate->addMonths($i - 1);
                    if ($baseDate->day > $card->closing_day) {
                        $invoiceDate->addMonth();
                    }
                }
                
                // Set the exact date to the due day of that invoice month
                $invoiceDate->day($card->due_day);

                $transaction = Transaction::create([
                    'user_id' => $user->id,
                    'family_id' => $familyIdToSave,
                    'type' => $request->type,
                    'amount' => $installmentAmount,
                    'description' => $request->description . ' (' . $i . '/' . $request->installments . ')',
                    'category' => $category,
                    'transaction_date' => $invoiceDate->format('Y-m-d'),
                    'end_date' => null,
                    'credit_card_id' => $card->id,
                    'installments' => $request->installments,
                    'installment_number' => $i,
                ]);

                $this->checkBudgetAlert($transaction, $user, $familyIdToSave);
            }
        } else {
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'family_id' => $familyIdToSave,
                'type' => $request->type,
                'amount' => $request->amount,
                'description' => $request->description,
                'category' => $category,
                'transaction_date' => $request->transaction_date,
                'end_date' => in_array($request->type, ['fixed_income', 'fixed_expense']) ? $request->end_date : null,
                'credit_card_id' => $request->credit_card_id,
            ]);

            $this->checkBudgetAlert($transaction, $user, $familyIdToSave);
        }

        return back()->with('message', 'Lançamento adicionado com sucesso!');
    }

    public function update(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        if ($profileType === 'family') {
            if ($transaction->family_id !== $familyId) abort(403);
        } else {
            if ($transaction->user_id !== $user->id || $transaction->family_id !== null) abort(403);
        }

        $request->validate([
            'type' => 'required|in:fixed_income,fixed_expense,extra_income,extra_expense',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'transaction_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:transaction_date',
        ]);

        $dataToUpdate = $request->only(['type', 'amount', 'description', 'category', 'transaction_date']);
        $dataToUpdate['end_date'] = in_array($request->type, ['fixed_income', 'fixed_expense']) ? $request->end_date : null;

        if (empty($dataToUpdate['category'])) {
            $familyIdToUpdate = ($profileType === 'family') ? $familyId : null;
            $dataToUpdate['category'] = $this->autoCategorize($request->description, $request->type, $user->id, $familyIdToUpdate);
        }

        $transaction->update($dataToUpdate);

        $familyIdToUpdate = ($profileType === 'family') ? $familyId : null;
        $this->checkBudgetAlert($transaction, $user, $familyIdToUpdate);

        return back()->with('message', 'Lançamento atualizado!');
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');

        if ($profileType === 'family') {
            if ($transaction->family_id !== $familyId) abort(403);
        } else {
            if ($transaction->user_id !== $user->id || $transaction->family_id !== null) abort(403);
        }

        $transaction->delete();
        return back()->with('message', 'Lançamento excluído!');
    }

    private function autoCategorize($description, $type, $userId, $familyId)
    {
        $descLower = strtolower($description);

        // 1. Learning Phase: Check if this user/family already categorized a similar description before
        $query = Transaction::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->where('description', 'LIKE', '%' . $description . '%');

        if ($familyId) {
            $query->where('family_id', $familyId);
        } else {
            $query->where('user_id', $userId)->whereNull('family_id');
        }

        $learnedTransaction = $query->orderBy('created_at', 'desc')->first();
        if ($learnedTransaction) {
            return $learnedTransaction->category;
        }

        // 2. Static Dictionary Phase: If no past learning found, use the global dictionary
        $dictionary = [
            'Alimentação' => ['mercado', 'supermercado', 'ifood', 'padaria', 'restaurante', 'lanche', 'pizza', 'hamburguer', 'açougue', 'mcdonalds', 'bk', 'burger king', 'comida', 'rappi', 'ze delivery', 'carrefour', 'pao de acucar'],
            'Transporte' => ['uber', '99', 'gasolina', 'combustivel', 'posto', 'onibus', 'metro', 'trem', 'estacionamento', 'pedagio', 'ipva', 'seguro auto', 'mecanico', 'oficina', 'passagem', 'voo'],
            'Contas Básicas' => ['luz', 'energia', 'agua', 'sanepar', 'sabesp', 'copel', 'internet', 'vivo', 'claro', 'tim', 'oi', 'telefone', 'celular', 'gas', 'iptu', 'aluguel', 'condominio', 'cagece', 'cemig'],
            'Lazer & Entretenimento' => ['cinema', 'filme', 'teatro', 'show', 'ingresso', 'festa', 'balada', 'netflix', 'spotify', 'amazon prime', 'disney', 'hbo', 'jogo', 'steam', 'psn', 'xbox', 'nintendo', 'clube'],
            'Saúde' => ['farmacia', 'remedio', 'medicamento', 'medico', 'consulta', 'hospital', 'dentista', 'terapia', 'psicologo', 'exame', 'unimed', 'bradesco saude', 'amil', 'sulamerica', 'academia', 'gympass'],
            'Educação' => ['escola', 'faculdade', 'universidade', 'curso', 'livro', 'material', 'mensalidade', 'ingles', 'idioma', 'udemy', 'alura', 'creche'],
            'Casa & Decoração' => ['moveis', 'eletrodomestico', 'reforma', 'construcao', 'decoracao', 'manutencao', 'leroy', 'telhanorte', 'tokstok'],
            'Vestuário' => ['roupa', 'camisa', 'calca', 'tenis', 'sapato', 'loja', 'shopping', 'renner', 'riachuelo', 'cea', 'zara', 'shein', 'shopee'],
            'Animais' => ['pet', 'petshop', 'racao', 'veterinario', 'vacina', 'cachorro', 'gato', 'cobasi', 'petz'],
            'Salário & Renda' => ['salario', 'pagamento', 'adiantamento', 'vale', 'bonus', 'decimo', 'ferias', 'rendimento', 'dividendo', 'prolabore', 'reembolso'],
            'Transferências' => ['pix', 'ted', 'doc', 'transferencia', 'deposito'],
            'Impostos & Taxas' => ['imposto', 'taxa', 'darf', 'das', 'iof', 'multa'],
        ];

        foreach ($dictionary as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($descLower, $keyword)) {
                    return $category;
                }
            }
        }

        return str_contains($type, 'income') ? 'Outras Receitas' : 'Outros Gastos';
    }

    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048', // max 2MB
        ], [
            'csv_file.max' => 'O arquivo CSV não pode ser maior que 2MB.',
            'csv_file.mimes' => 'O arquivo deve ser do formato CSV.',
        ]);

        $user = $request->user();
        $profileType = session('active_profile_type', 'personal');
        $familyId = session('active_family_id');
        $familyIdToSave = ($profileType === 'family') ? $familyId : null;

        $file = $request->file('csv_file');
        $handle = fopen($file->getPathname(), "r");
        
        $count = 0;
        $maxLines = 1000;
        $isFirstRow = true;
        
        $dateIdx = 0;
        $descIdx = 1;
        $amountIdx = 2;
        $categoryIdx = null;
        $typeIdx = null;

        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            if ($count >= $maxLines) {
                break; // Stop processing to prevent timeout/memory exhaustion
            }

            if (count($data) < 3) {
                $data = explode(',', implode(';', $data));
            }
            if ($isFirstRow) {
                $isFirstRow = false;
                
                $lowerHeaders = array_map(function($h) {
                    // remove BOM if exists
                    return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h)));
                }, $data);
                
                $hasHeader = false;
                foreach ($lowerHeaders as $i => $header) {
                    if (str_contains($header, 'data')) {
                        $dateIdx = $i;
                        $hasHeader = true;
                    } elseif (str_contains($header, 'descri')) {
                        $descIdx = $i;
                        $hasHeader = true;
                    } elseif (str_contains($header, 'valor') || str_contains($header, 'amount')) {
                        $amountIdx = $i;
                        $hasHeader = true;
                    } elseif (str_contains($header, 'categoria')) {
                        $categoryIdx = $i;
                    } elseif (str_contains($header, 'tipo')) {
                        $typeIdx = $i;
                    }
                }
                
                if ($hasHeader) {
                    continue;
                }
            }

            $maxIdx = max($dateIdx, $descIdx, $amountIdx);
            if (count($data) > $maxIdx) {
                try {
                    $dateStr = trim($data[$dateIdx]);
                    if (str_contains($dateStr, '/')) {
                        $date = Carbon::createFromFormat('d/m/Y', $dateStr)->format('Y-m-d');
                    } else {
                        $date = Carbon::parse($dateStr)->format('Y-m-d');
                    }

                    $desc = trim($data[$descIdx]);
                    $amountStr = trim($data[$amountIdx]);
                    $amountStr = str_replace(['R$', ' '], '', $amountStr);
                    // if it uses dot for thousands and comma for decimals like 1.200,50
                    if (str_contains($amountStr, ',') && str_contains($amountStr, '.')) {
                        $amountStr = str_replace('.', '', $amountStr);
                        $amountStr = str_replace(',', '.', $amountStr);
                    } else if (str_contains($amountStr, ',')) {
                        $amountStr = str_replace(',', '.', $amountStr);
                    }
                    $amountVal = (float) $amountStr;

                    $type = $amountVal >= 0 ? 'extra_income' : 'extra_expense';
                    
                    if ($typeIdx !== null && isset($data[$typeIdx])) {
                        $typeStr = strtolower(trim($data[$typeIdx]));
                        if (str_contains($typeStr, 'renda fixa')) {
                            $type = 'fixed_income';
                        } elseif (str_contains($typeStr, 'gasto fixo')) {
                            $type = 'fixed_expense';
                        } elseif (str_contains($typeStr, 'renda extra')) {
                            $type = 'extra_income';
                        } elseif (str_contains($typeStr, 'gasto extra')) {
                            $type = 'extra_expense';
                        }
                    }

                    $amount = abs($amountVal);

                    $category = null;
                    if ($categoryIdx !== null && isset($data[$categoryIdx]) && trim($data[$categoryIdx]) !== 'Sem Categoria') {
                        $category = trim($data[$categoryIdx]);
                    }
                    
                    if (empty($category)) {
                        $category = $this->autoCategorize($desc, $type, $user->id, $familyIdToSave);
                    }

                    $transaction = Transaction::create([
                        'user_id' => $user->id,
                        'family_id' => $familyIdToSave,
                        'type' => $type,
                        'amount' => $amount,
                        'description' => $desc,
                        'category' => $category,
                        'transaction_date' => $date,
                    ]);

                    $this->checkBudgetAlert($transaction, $user, $familyIdToSave);
                    $count++;

                } catch (\Exception $e) {
                    continue;
                }
            }
        }
        fclose($handle);

        return back()->with('message', "{$count} lançamentos importados com sucesso!");
    }

    private function checkBudgetAlert($transaction, $user, $familyId)
    {
        if (!in_array($transaction->type, ['fixed_expense', 'extra_expense'])) return;

        $month = Carbon::parse($transaction->transaction_date)->month;
        $year = Carbon::parse($transaction->transaction_date)->year;
        
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        if ($familyId) {
            $budget = \App\Models\Budget::where('family_id', $familyId)->where('category', $transaction->category)->first();
        } else {
            $budget = \App\Models\Budget::where('user_id', $user->id)->whereNull('family_id')->where('category', $transaction->category)->first();
        }

        if ($budget) {
            $query = Transaction::where('category', $transaction->category)
                ->whereIn('type', ['fixed_expense', 'extra_expense'])
                ->whereBetween('transaction_date', [$startDate, $endDate]);
                
            if ($familyId) {
                $query->where('family_id', $familyId);
            } else {
                $query->where('user_id', $user->id)->whereNull('family_id');
            }

            $spent = $query->sum('amount');
            $percentage = ($spent / $budget->amount) * 100;

            if ($percentage >= 90) {
                $user->notify(new \App\Notifications\BudgetAlert($transaction->category, round($percentage, 1)));
            }
        }
    }

    private function calculateStats($transactions)
    {
        $fixedIncome = $transactions->where('type', 'fixed_income')->sum('amount');
        $fixedExpense = $transactions->where('type', 'fixed_expense')->sum('amount');
        $extraIncome = $transactions->where('type', 'extra_income')->sum('amount');
        $extraExpense = $transactions->where('type', 'extra_expense')->sum('amount');

        $totalIncome = $fixedIncome + $extraIncome;
        $totalExpense = $fixedExpense + $extraExpense;

        return [
            'fixedIncome' => (float) $fixedIncome,
            'fixedExpense' => (float) $fixedExpense,
            'extraIncome' => (float) $extraIncome,
            'extraExpense' => (float) $extraExpense,
            'totalIncome' => (float) $totalIncome,
            'totalExpense' => (float) $totalExpense,
            'balance' => (float) ($totalIncome - $totalExpense),
        ];
    }
}
