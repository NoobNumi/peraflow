<?php

namespace App\Http\Requests;

use App\Support\Recurrence;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    /** The kinds of movement Quick Add can record. */
    public const TYPES = ['income', 'expense', 'transfer', 'savings'];

    /** Types that touch a single named account rather than two. */
    private const NEEDS_ACCOUNT = ['income', 'expense', 'savings'];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Restricting the ids to the user's own rows is what stops one person
        // moving money in another person's account.
        $accountIds = $this->user()->accounts()->pluck('id')->all();
        $goalIds = $this->user()->savingsGoals()->pluck('id')->all();
        $billIds = $this->user()->recurringExpenses()->pluck('id')->all();

        $type = $this->input('type');

        return [
            'type' => ['required', Rule::in(self::TYPES)],
            'category' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'account_id' => [Rule::requiredIf(in_array($type, self::NEEDS_ACCOUNT, true)), Rule::in($accountIds)],
            'from_account_id' => [Rule::requiredIf($type === 'transfer'), Rule::in($accountIds)],
            'to_account_id' => [Rule::requiredIf($type === 'transfer'), Rule::in($accountIds)],
            'goal_id' => [Rule::requiredIf($type === 'savings'), Rule::in($goalIds)],
            'bill_id' => ['nullable', Rule::in($billIds)],
            'bill_due_on' => ['nullable', 'required_with:bill_id', 'date_format:Y-m-d'],
            'not_a_bill' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Checks that compare two fields, which no single-field rule can express.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $from = $this->input('from_account_id');

                // Only meaningful once both accounts are actually present.
                if ($this->input('type') === 'transfer' && $from !== null && $from === $this->input('to_account_id')) {
                    $validator->errors()->add('to_account_id', 'Choose a different account to transfer to.');
                }
            },
            function (Validator $validator) {
                if (! $this->input('bill_id') || $validator->errors()->hasAny(['bill_id', 'bill_due_on'])) {
                    return;
                }

                $bill = $this->user()->recurringExpenses()->find($this->input('bill_id'));
                $due = Carbon::parse($this->input('bill_due_on'))->startOfDay();

                if (Recurrence::between($bill->due_rule, null, $due, $due)->isEmpty()) {
                    $validator->errors()->add('bill_due_on', 'That bill is not due on that date.');
                }
            },
        ];
    }
}
