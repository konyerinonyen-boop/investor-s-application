<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\RepaymentSchedule;
use Illuminate\Http\Request;

class RepaymentScheduleController
{
    public function index(Request $request)
    {
        $query = RepaymentSchedule::query()
            ->whereHas('loan', function ($loan) use ($request) {
                $loan->where('investor_id', $request->user()->id);
            });

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('loan_id')) {
            $query->where('loan_id', $request->integer('loan_id'));
        }

        $schedules = $query
            ->with('loan')
            ->orderBy('due_date')
            ->paginate(min((int) $request->integer('per_page', 15), 100));

        return response()->json([
            'success' => true,
            'data' => $schedules,
        ]);
    }

    public function show(Request $request, int $scheduleId)
    {
        $schedule = RepaymentSchedule::query()
            ->whereHas('loan', function ($loan) use ($request) {
                $loan->where('investor_id', $request->user()->id);
            })
            ->with('loan')
            ->findOrFail($scheduleId);

        return response()->json([
            'success' => true,
            'data' => $schedule,
        ]);
    }

    public function loanSchedules(Request $request, int $loanId)
    {
        $loan = $request->user()
            ->loans()
            ->findOrFail($loanId);

        $schedules = $loan->schedules()
            ->orderBy('due_date')
            ->paginate(min((int) $request->integer('per_page', 15), 100));

        return response()->json([
            'success' => true,
            'data' => [
                'loan' => [
                    'id' => $loan->id,
                    'principal_amount' => $loan->principal_amount,
                    'interest_rate' => $loan->interest_rate,
                    'term_months' => $loan->term_months,
                    'status' => $loan->status,
                    'maturity_date' => $loan->maturity_date,
                ],
                'schedules' => $schedules,
            ],
        ]);
    }
}
