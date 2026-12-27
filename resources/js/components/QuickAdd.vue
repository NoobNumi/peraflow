<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import type { DateValue } from '@internationalized/date'
import { DateFormatter, getLocalTimeZone, today } from '@internationalized/date'
import { CalendarIcon } from '@lucide/vue'
import { cn } from '@/lib/utils'
import { Calendar } from '@/components/ui/calendar'
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover'
import { router } from '@inertiajs/vue3'
import { formatCurrency } from '@/lib/currency'
import type { BillOption } from '@/types'

interface AccountOption {
    id: number
    name: string
    type: string
    balance: number
}

interface GoalOption {
    id: number
    name: string
}

const props = defineProps<{
    open: boolean
    accounts: AccountOption[]
    goals: GoalOption[]
    bills: BillOption[]
    budgets: string[]
}>()

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void
}>()

const currentDate = today(getLocalTimeZone())
const date = ref<DateValue>(currentDate)

const df = new DateFormatter('en-US', {
    dateStyle: 'long',
})
const currentStep = ref(1)
const isSaving = ref(false)
const errorMessage = ref('')

const transactionTypes = [
    {
        value: 'income',
        label: 'Income',
        description: 'Money you received',
    },
    {
        value: 'expense',
        label: 'Expense',
        description: 'Money you spent',
    },
    {
        value: 'transfer',
        label: 'Transfer',
        description: 'Move money between accounts',
    },
    {
        value: 'savings',
        label: 'Savings',
        description: 'Set money aside for a goal',
    },
]

const categories = {
    income: [
        { value: 'salary', label: 'Salary' },
        { value: 'freelance', label: 'Freelance' },
        { value: 'refund', label: 'Refund' },
        { value: 'other', label: 'Other income' },
    ],

    expense: [
        { value: 'groceries', label: 'Groceries' },
        { value: 'entertainment', label: 'Entertainment' },
        { value: 'utilities', label: 'Utilities' },
        { value: 'transportation', label: 'Transportation' },
        { value: 'healthcare', label: 'Healthcare' },
        { value: 'education', label: 'Education' },
        { value: 'travel', label: 'Travel' },
        { value: 'gifts', label: 'Gifts' },
        { value: 'other', label: 'Other expense' },
    ],
}

function blankForm() {
    return {
        type: '',
        category: '',
        amount: '',
        date: currentDate.toString(),
        description: '',
        accountId: '',
        fromAccountId: '',
        toAccountId: '',
        goalId: '',
        bill: '',
    }
}

const form = reactive(blankForm())

const selectedTransaction = computed(() => {
    return transactionTypes.find(
        type => type.value === form.type
    )
})

const availableCategories = computed(() => {
    if (form.type === 'income') {
        return categories.income
    }

    if (form.type === 'expense') {
        // The user's own budgets come first, since picking one is what counts
        // the expense against it.
        const names = props.budgets.map((name) => name.trim().toLowerCase())

        return [
            ...props.budgets.map((name) => ({ value: name, label: name })),
            ...categories.expense.filter((category) => !names.includes(category.value)),
        ]
    }

    return []
})

const NOT_A_BILL = 'none'

const billKey = (bill: BillOption) => `${bill.id}|${bill.due_on}`

const selectedBill = computed(() => props.bills.find((bill) => billKey(bill) === form.bill))

/**
 * Fill in what the bill already tells us, without overwriting anything the
 * user typed themselves.
 */
watch(selectedBill, (bill, previous) => {
    const untouched = (value: string | number, suggestion?: string | number) =>
        value === '' || (suggestion !== undefined && String(value) === String(suggestion))

    if (untouched(form.amount, previous?.amount)) {
        form.amount = bill?.amount ? String(bill.amount) : ''
    }

    if (untouched(form.description, previous?.name)) {
        form.description = bill?.name ?? ''
    }
})

const canSave = computed(() => {
    const amount = parseFloat(form.amount)
    if (!amount || amount <= 0 || !form.date) {
        return false
    }

    if (form.type === 'income' || form.type === 'expense') {
        return !!form.accountId
    }

    if (form.type === 'transfer') {
        return !!form.fromAccountId && !!form.toAccountId && form.fromAccountId !== form.toAccountId
    }

    if (form.type === 'savings') {
        return !!form.accountId && !!form.goalId
    }

    return false
})

function selectTransactionType(type: string) {
    form.type = type
    form.category = ''
    form.accountId = ''
    form.fromAccountId = ''
    form.toAccountId = ''
    form.goalId = ''
    form.bill = ''
    errorMessage.value = ''

    currentStep.value = 2
}

function goBack() {
    currentStep.value = 1
    errorMessage.value = ''
}

function selectDate(value: DateValue | undefined, close: () => void) {
    if (!value) return

    date.value = value
    form.date = value.toString()

    close()
}

function resetForm() {
    Object.assign(form, blankForm())
    date.value = currentDate
    currentStep.value = 1
    errorMessage.value = ''
}

function closeDialog() {
    emit('update:open', false)
}

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            resetForm()
        }
    },
)

function saveTransaction() {
    if (!canSave.value || isSaving.value) return

    let payload: Record<string, string>

    if (form.type === 'transfer') {
        payload = {
            type: form.type,
            amount: form.amount,
            date: form.date,
            description: form.description,
            from_account_id: form.fromAccountId,
            to_account_id: form.toAccountId,
        }
    } else if (form.type === 'savings') {
        payload = {
            type: form.type,
            amount: form.amount,
            date: form.date,
            description: form.description,
            account_id: form.accountId,
            goal_id: form.goalId,
        }
    } else {
        payload = {
            type: form.type,
            category: form.category,
            amount: form.amount,
            date: form.date,
            description: form.description,
            account_id: form.accountId,
        }

        if (form.type === 'expense' && selectedBill.value) {
            payload.bill_id = String(selectedBill.value.id)
            payload.bill_due_on = selectedBill.value.due_on
        } else if (form.type === 'expense' && form.bill === NOT_A_BILL) {
            payload.not_a_bill = '1'
        }
    }

    isSaving.value = true
    errorMessage.value = ''

    router.post(route('transactions.store'), payload, {
        preserveScroll: true,
        onSuccess: () => {
            closeDialog()
        },
        onError: (errors) => {
            errorMessage.value = Object.values(errors)[0] ?? 'Something went wrong. Please try again.'
        },
        onFinish: () => {
            isSaving.value = false
        },
    })
}
</script>

<template>
    <Dialog :open="open" @update:open="(value) => emit('update:open', value)">
        <DialogContent class="max-h-[95vh] overflow-y-auto sm:max-w-[600px]">
            <DialogHeader>
                <DialogTitle>
                    {{ currentStep === 1
                        ? 'What are you adding?'
                        : `Add ${selectedTransaction?.label}`
                    }}
                </DialogTitle>

                <DialogDescription>
                    {{
                        currentStep === 1
                            ? 'Choose what happened with your money.'
                            : 'Enter the details of this transaction.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="currentStep === 1" class="grid gap-3">
                <button v-for="type in transactionTypes" :key="type.value" type="button"
                    class="flex flex-col items-start rounded-xl border border-border p-4 text-left transition hover:border-primary hover:bg-primary/5"
                    @click="selectTransactionType(type.value)">
                    <span class="font-medium">
                        {{ type.label }}
                    </span>

                    <span class="mt-1 text-sm text-muted-foreground">
                        {{ type.description }}
                    </span>
                </button>
            </div>

            <div v-else-if="accounts.length === 0" class="grid gap-4">
                <p class="text-sm text-muted-foreground">
                    You don't have any accounts yet. Finish setup to add one before logging transactions.
                </p>
                <div class="flex justify-start">
                    <Button type="button" variant="outline" @click="goBack">
                        ← Back
                    </Button>
                </div>
            </div>

            <div v-else-if="form.type === 'savings' && goals.length === 0" class="grid gap-4">
                <p class="text-sm text-muted-foreground">
                    You don't have any savings goals yet. Add one during setup before logging contributions.
                </p>
                <div class="flex justify-start">
                    <Button type="button" variant="outline" @click="goBack">
                        ← Back
                    </Button>
                </div>
            </div>

            <div v-else class="grid gap-5">

                <template v-if="form.type === 'income' || form.type === 'expense'">
                    <div class="grid gap-2">
                        <Label>Account</Label>

                        <Select v-model="form.accountId">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select account" />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem v-for="account in accounts" :key="account.id" :value="String(account.id)">
                                    {{ account.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="form.type === 'expense' && bills.length" class="grid gap-2">
                        <Label>Which bill is this for?</Label>

                        <Select v-model="form.bill">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Optional" />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem :value="NOT_A_BILL">Not a bill</SelectItem>
                                <SelectItem v-for="bill in bills" :key="billKey(bill)" :value="billKey(bill)">
                                    {{ bill.name }} · {{ bill.due_label }} · {{ formatCurrency(bill.amount) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-2">
                        <Label>Category</Label>

                        <Select v-model="form.category">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select category" />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem v-for="category in availableCategories" :key="category.value"
                                    :value="category.value">
                                    {{ category.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-2">
                        <Label for="amount">
                            Amount
                        </Label>

                        <Input id="amount" v-model="form.amount" type="number" min="0" step="0.01" placeholder="0.00" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="date">
                            Date
                        </Label>

                        <Popover v-slot="{ close }">
                            <PopoverTrigger as-child>
                                <Button variant="outline" type="button" :class="cn(
                                    'w-full justify-start text-left font-normal',
                                    !date && 'text-muted-foreground'
                                )">
                                    <CalendarIcon />

                                    {{ date
                                        ? df.format(date.toDate(getLocalTimeZone()))
                                        : 'Pick a date'
                                    }}
                                </Button>
                            </PopoverTrigger>

                            <PopoverContent class="w-auto p-0" align="start">
                                <Calendar v-model="date" :default-placeholder="today(getLocalTimeZone())"
                                    layout="month-and-year" initial-focus
                                    @update:model-value="selectDate($event, close)" />
                            </PopoverContent>
                        </Popover>
                    </div>

                    <div class="grid gap-2">
                        <Label for="description">
                            Description
                        </Label>

                        <Input id="description" v-model="form.description" placeholder="Optional" />
                    </div>
                </template>

                <template v-else-if="form.type === 'transfer'">

                    <div class="grid gap-2">
                        <Label>
                            From account
                        </Label>

                        <Select v-model="form.fromAccountId">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select account" />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem v-for="account in accounts" :key="account.id" :value="String(account.id)">
                                    {{ account.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-2">
                        <Label>
                            To account
                        </Label>

                        <Select v-model="form.toAccountId">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select account" />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem v-for="account in accounts" :key="account.id" :value="String(account.id)">
                                    {{ account.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-2">
                        <Label for="transfer-amount">
                            Amount
                        </Label>

                        <Input id="transfer-amount" v-model="form.amount" type="number" min="0" step="0.01"
                            placeholder="0.00" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="transfer-date">
                            Date
                        </Label>

                        <Input id="transfer-date" v-model="form.date" type="date" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="transfer-description">
                            Description
                        </Label>

                        <Input id="transfer-description" v-model="form.description" placeholder="Optional" />
                    </div>

                </template>

                <template v-else-if="form.type === 'savings'">
                    <div class="grid gap-2">
                        <Label>Goal</Label>

                        <Select v-model="form.goalId">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select goal" />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem v-for="goal in goals" :key="goal.id" :value="String(goal.id)">
                                    {{ goal.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-2">
                        <Label>From account</Label>

                        <Select v-model="form.accountId">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select account" />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem v-for="account in accounts" :key="account.id" :value="String(account.id)">
                                    {{ account.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-2">
                        <Label for="savings-amount">
                            Amount
                        </Label>

                        <Input id="savings-amount" v-model="form.amount" type="number" min="0" step="0.01" placeholder="0.00" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="savings-date">
                            Date
                        </Label>

                        <Input id="savings-date" v-model="form.date" type="date" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="savings-description">
                            Description
                        </Label>

                        <Input id="savings-description" v-model="form.description" placeholder="Optional" />
                    </div>
                </template>

                <p v-if="errorMessage" class="text-sm text-destructive">{{ errorMessage }}</p>

                <div class="flex justify-between pt-2">
                    <Button type="button" variant="outline" @click="goBack">
                        ← Back
                    </Button>

                    <Button type="button" :disabled="!canSave || isSaving" @click="saveTransaction">
                        {{ isSaving ? 'Saving...' : 'Save transaction' }}
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
