<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Records what actually happened to the user's money, and can undo it.
 *
 * Each kind of transaction is described once, as the set of balance changes it
 * represents. Recording walks that list forwards and removing walks it
 * backwards, so a new transaction type only has to be described in one place
 * and its reversal follows automatically.
 */
class TransactionRecorder
{
    /**
     * @param  array<string, mixed>  $data  Validated input from StoreTransactionRequest.
     */
    public function record(User $user, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $data) {
            $transaction = $user->transactions()->create($this->attributes($user, $data));

            // The owner is already in hand, so spare the lookup in effects().
            $transaction->setRelation('user', $user);

            $this->shiftBalances($transaction, 1);

            return $transaction;
        });
    }

    /**
     * Delete an entry and put every balance back the way it was.
     */
    public function remove(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $this->shiftBalances($transaction, -1);

            $transaction->delete();
        });
    }

    /**
     * The balance changes a transaction represents, as [model, column, delta].
     *
     * Deltas are signed from the perspective of recording the transaction.
     *
     * @return array<int, array{0: Model|null, 1: string, 2: float}>
     */
    private function effects(Transaction $transaction): array
    {
        $user = $transaction->user;
        $account = $transaction->account;
        $amount = (float) $transaction->amount;
        $metadata = $transaction->metadata ?? [];

        return match ($transaction->type) {
            'income' => [
                [$account, 'current_balance', $amount],
            ],
            'expense' => [
                [$account, 'current_balance', -$amount],
            ],
            'savings' => [
                [$account, 'current_balance', -$amount],
                [$user->savingsGoals()->find($metadata['goal_id'] ?? null), 'current_amount', $amount],
            ],
            'transfer' => [
                [$account, 'current_balance', -$amount],
                [$user->accounts()->find($metadata['to_account_id'] ?? null), 'current_balance', $amount],
            ],
            default => [],
        };
    }

    /**
     * Apply a transaction's effects, or their opposite when $direction is -1.
     */
    private function shiftBalances(Transaction $transaction, int $direction): void
    {
        foreach ($this->effects($transaction) as [$model, $column, $delta]) {
            // increment() accepts a negative amount, so one call covers both ways.
            $model?->increment($column, $delta * $direction);
        }
    }

    /**
     * Build the row to store, resolving every referenced model through the
     * owner so an id from elsewhere can never be reached.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(User $user, array $data): array
    {
        $type = $data['type'];

        $common = [
            'type' => $type,
            'description' => ($data['description'] ?? '') ?: ucfirst($type),
            'amount' => $data['amount'],
            'occurred_on' => $data['date'],
        ];

        if ($type === 'transfer') {
            $from = $user->accounts()->findOrFail($data['from_account_id']);
            $to = $user->accounts()->findOrFail($data['to_account_id']);

            return [
                ...$common,
                // A transfer is filed against the account the money left.
                'account_id' => $from->id,
                'metadata' => [
                    'to_account_id' => $to->id,
                    'to_account_name' => $to->name,
                    'from_account_name' => $from->name,
                ],
            ];
        }

        $account = $user->accounts()->findOrFail($data['account_id']);

        if ($type === 'savings') {
            $goal = $user->savingsGoals()->findOrFail($data['goal_id']);

            return [
                ...$common,
                'account_id' => $account->id,
                // Names are copied in so Activity still reads correctly if the
                // goal is renamed or removed later.
                'metadata' => [
                    'goal_id' => $goal->id,
                    'goal_name' => $goal->name,
                ],
            ];
        }

        $entry = [
            ...$common,
            'account_id' => $account->id,
            'category' => $data['category'] ?? null,
        ];

        if ($type === 'expense' && ! empty($data['bill_id'])) {
            $bill = $user->recurringExpenses()->findOrFail($data['bill_id']);

            return [
                ...$entry,
                'description' => ($data['description'] ?? '') ?: $bill->name,
                // The due date says which payment this is, so paying early or
                // late settles the right one.
                'metadata' => [
                    'bill_id' => $bill->id,
                    'bill_name' => $bill->name,
                    'bill_due_on' => $data['bill_due_on'],
                ],
            ];
        }

        if ($type === 'expense' && ! empty($data['not_a_bill'])) {
            return [...$entry, 'metadata' => ['not_a_bill' => true]];
        }

        return $entry;
    }
}
