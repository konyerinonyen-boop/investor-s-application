<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class PortfolioService
{
    /**
     * Build the dashboard summary for the authenticated investor.
     */
    public function summary(User $user): array
    {
        /*
         * Wallet and recent wallet transactions.
         */
        $wallet = $user->wallet()
            ->with([
                'transactions' => function ($query) {
                    $query->latest()->limit(5);
                },
            ])
            ->first();

        /*
         * Current equity holdings.
         */
        $equityHoldings = $user->equityHoldings()
            ->with('round.product')
            ->where('units', '>', 0)
            ->get();

        /*
         * Latest equity investments.
         */
        $investments = $user->investments()
            ->with('round.product')
            ->latest()
            ->limit(5)
            ->get();

        /*
         * Latest loan investments.
         */
        $loans = $user->loans()
            ->with('offer.product')
            ->latest()
            ->limit(5)
            ->get();

        /*
         * Latest notifications.
         */
        $notifications = $user->notifications()
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($notification) {
                $notificationData = $notification->data ?? [];

                return [
                    'id' => $notification->id,
                    'title' => $notificationData['title'] ?? 'Notification',
                    'message' => $notificationData['message']
                        ?? $notificationData['body']
                        ?? null,
                    'type' => $notificationData['type'] ?? null,
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at,
                ];
            });

        /*
         * Total amount invested through completed primary
         * equity investments.
         */
        $totalInvested = $user->investments()
            ->where('status', 'completed')
            ->sum('amount');

        /*
         * Estimated value of current equity holdings.
         *
         * This uses the current equity round price per unit.
         * It is an estimate, not a guaranteed resale value.
         */
        $portfolioValue = DB::table('equity_holdings')
            ->join(
                'equity_rounds',
                'equity_rounds.id',
                '=',
                'equity_holdings.equity_round_id'
            )
            ->where('equity_holdings.investor_id', $user->id)
            ->where('equity_holdings.units', '>', 0)
            ->selectRaw(
                'COALESCE(
                    SUM(equity_holdings.units * equity_rounds.price_per_unit),
                    0
                ) as total'
            )
            ->value('total');

        /*
         * Total units currently owned.
         */
        $totalEquityUnits = $user->equityHoldings()
            ->where('units', '>', 0)
            ->sum('units');

        /*
         * Dashboard summary response.
         */
        return [
            'investor' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar' => $user->avatar,
                'country' => $user->country,
                'account_type' => $user->account_type,
                'kyc_status' => $user->kyc_status,
                'email_verified_at' => $user->email_verified_at,
            ],

            'summary' => [
                'total_invested' => number_format(
                    (float) $totalInvested,
                    2,
                    '.',
                    ''
                ),

                'portfolio_value' => number_format(
                    (float) $portfolioValue,
                    2,
                    '.',
                    ''
                ),

                'wallet_balance' => number_format(
                    (float) ($wallet?->balance ?? 0),
                    2,
                    '.',
                    ''
                ),

                'wallet_currency' => $wallet?->currency ?? 'NGN',

                'equity_units' => number_format(
                    (float) $totalEquityUnits,
                    6,
                    '.',
                    ''
                ),

                'active_equity_positions' => $equityHoldings->count(),
            ],

            'equity_holdings' => $equityHoldings,

            'investments' => $investments,

            'loans' => $loans,

            'recent_transactions' => $wallet?->transactions ?? collect(),

            'recent_notifications' => $notifications,
        ];
    }
}
