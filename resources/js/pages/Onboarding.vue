<script setup lang="ts">
import EditItem from '@/components/EditItem.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Stepper, StepperIndicator, StepperItem, StepperSeparator, StepperTitle, StepperTrigger } from '@/components/ui/stepper';
import type { DateValue } from '@internationalized/date';
import { DateFormatter } from '@internationalized/date';
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Banknote, CalendarIcon, CreditCard, Pencil, Plus, Receipt, Target, Wallet, X } from 'lucide-vue-next';
import { computed, reactive, ref, type Component } from 'vue';
import { Checkbox } from '@/components/ui/checkbox'


type OnboardingStep = {
    step: number;
    title: string;
    eyebrow: string;
    heading: string;
    description: string;
    icon: Component;
    optional?: boolean;
};

type Account = {
    type: string;
    name: string;
    balance: string;
};

type IncomeSource = {
    type: string;
    name: string;
    amount: string;
    frequency: string;
    timing: string;
    variable: boolean;
};

type Bill = {
    category: string;
    name: string;
    amount: string;
    due: string;
    variable: boolean;
};

type SpendingPlan = {
    name: string;
    amount: string;
    frequency: string;
};

type Goal = {
    name: string;
    target: string;
    monthly: string;
};

const activeStep = ref(1);
const isSaving = ref(false);
const submitError = ref<string | null>(null);
const incomeNextPayDate = ref<DateValue>();
const dateFormatter = new DateFormatter('en-US', {
    dateStyle: 'long',
});

const steps: OnboardingStep[] = [
    {
        step: 1,
        title: 'Balances',
        eyebrow: 'Step 1',
        heading: 'Where is your money right now?',
        description: 'Add the accounts and wallets you currently use. You can always add more later.',
        icon: Wallet,
    },
    {
        step: 2,
        title: 'Income',
        eyebrow: 'Step 2',
        heading: 'Where does your money come from?',
        description: 'Add the income sources you want PeraFlow to include in your forecast.',
        icon: Banknote,
        optional: true,
    },
    {
        step: 3,
        title: 'Bills',
        eyebrow: 'Step 3',
        heading: 'What money is already spoken for?',
        description: 'Add recurring expenses that PeraFlow should reserve money for.',
        icon: Receipt,
        optional: true,
    },
    {
        step: 4,
        title: 'Spending',
        eyebrow: 'Step 4',
        heading: 'What do you regularly spend money on?',
        description: 'Plan for flexible spending like groceries, transport, subscriptions, or anything else.',
        icon: CreditCard,
        optional: true,
    },
    {
        step: 5,
        title: 'Goals',
        eyebrow: 'Step 5',
        heading: 'What are you saving for?',
        description: 'Choose a goal or create your own. You can skip this and add one later.',
        icon: Target,
        optional: true,
    },
];

/**
 * The option lists come from the server so quick setup and Settings always
 * offer exactly the same labels.
 */
const props = withDefaults(
    defineProps<{
        alreadySetUp?: boolean;
        accountTypes?: string[];
        incomeTypes?: string[];
        incomeFrequencies?: string[];
        budgetFrequencies?: string[];
    }>(),
    {
        alreadySetUp: false,
        accountTypes: () => ['Bank', 'E-wallet', 'Cash', 'Savings', 'Other'],
        incomeTypes: () => ['Salary', 'Freelance', 'Business', 'Allowance', 'Pension', 'Side income', 'Other'],
        incomeFrequencies: () => ['Weekly', 'Every 2 weeks', 'Twice a month', 'Monthly', 'Irregular'],
        budgetFrequencies: () => ['Weekly', 'Every 2 weeks', 'Monthly'],
    },
);

const weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
// Suggestions only — the user can type anything, and nothing here is assumed.
const billTypes = ['Rent', 'Electricity', 'Water', 'Internet', 'Phone', 'Insurance', 'Loan', 'Subscription', 'Tuition', 'Other'];
const spendingTypes = ['Groceries', 'Food', 'Transport', 'Subscriptions', 'Family support', 'Other'];
const goalTypes = ['Emergency fund', 'Vacation', 'New car', 'New home', 'Education', 'Big purchase', 'Custom goal'];

const accounts = ref<Account[]>([]);

const incomeSources = ref<IncomeSource[]>([]);
const bills = ref<Bill[]>([]);
const spendingPlans = ref<SpendingPlan[]>([]);
const goals = ref<Goal[]>([]);

const accountForm = reactive<Account>({ type: props.accountTypes[0], name: '', balance: '' });

// Edit-account modal state: which row is open, and a snapshot handed to the dialog.
const isAccountEditOpen = ref(false);
const editingAccountIndex = ref<number | null>(null);
const editingAccount = ref<Account | null>(null);
const incomeForm = reactive<IncomeSource>({
    type: props.incomeTypes[0],
    name: '',
    amount: '',
    frequency: 'Monthly',
    timing: '',
    variable: false,
});
const incomeTiming = reactive({
    weeklyDay: 'Friday',
    nextPayDate: '',
    firstDay: '15',
    secondDay: '30',
    monthlyDay: '15',
    notes: '',
});


const formatMoney = (amount: string | number) => {
    const num = typeof amount === 'string' ? parseFloat(amount) : amount;
    return num.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });
};

const billForm = reactive<Bill>({ category: 'Internet', name: '', amount: '', due: 'Every month on the 3rd', variable: false });
const spendingForm = reactive<SpendingPlan>({ name: '', amount: '', frequency: props.budgetFrequencies[0] });
const goalForm = reactive<Goal>({ name: '', target: '', monthly: '' });

const currentStep = computed(() => steps.find((step) => step.step === activeStep.value) ?? steps[0]);
const progressWidth = computed(() => `${((activeStep.value - 1) / (steps.length - 1)) * 100}%`);
const canContinue = computed(() => activeStep.value !== 1 || accounts.value.length > 0);

const chooseAccountType = (type: string) => {
    accountForm.type = type;
    if (!accountForm.name || props.accountTypes.includes(accountForm.name)) {
        accountForm.name = type === 'Cash' ? 'Cash wallet' : type;
    }
};

const addAccount = () => {
    if (!accountForm.name.trim()) return;

    accounts.value.push({
        type: accountForm.type,
        name: accountForm.name.trim(),
        balance: accountForm.balance || '0.00',
    });

    accountForm.name = '';
    accountForm.balance = '';
};

const startEditAccount = (index: number) => {
    editingAccountIndex.value = index;
    editingAccount.value = { ...accounts.value[index] };
    isAccountEditOpen.value = true;
};

const saveAccountEdit = (updated: Account) => {
    if (editingAccountIndex.value === null) return;

    accounts.value[editingAccountIndex.value] = updated;
    editingAccountIndex.value = null;
    editingAccount.value = null;
};

const addIncome = () => {
    if (!incomeForm.name.trim()) return;

    incomeSources.value.push({ ...incomeForm, name: incomeForm.name.trim(), timing: getIncomeTiming() });
    incomeForm.name = '';
    incomeForm.amount = '';
};

const getIncomeTiming = () => {
    if (incomeForm.frequency === 'Weekly') {
        return `Every ${incomeTiming.weeklyDay}`;
    }

    if (incomeForm.frequency === 'Every 2 weeks') {
        return incomeTiming.nextPayDate ? `Every 2 weeks from ${incomeTiming.nextPayDate}` : 'Every 2 weeks';
    }

    if (incomeForm.frequency === 'Twice a month') {
        return `Every month on day ${incomeTiming.firstDay} and day ${incomeTiming.secondDay}`;
    }

    if (incomeForm.frequency === 'Monthly') {
        return `Every month on day ${incomeTiming.monthlyDay}`;
    }

    return incomeTiming.notes || 'Irregular schedule';
};

const addBill = () => {
    if (!billForm.name.trim()) return;

    bills.value.push({ ...billForm, name: billForm.name.trim() });
    billForm.name = '';
    billForm.amount = '';
    billForm.variable = false;
};

const addSpendingPlan = () => {
    if (!spendingForm.name.trim()) return;

    spendingPlans.value.push({ ...spendingForm, name: spendingForm.name.trim() });
    spendingForm.amount = '';
};

const addGoal = () => {
    if (!goalForm.name.trim()) return;

    goals.value.push({ ...goalForm, name: goalForm.name.trim() });
    goalForm.target = '';
    goalForm.monthly = '';
};

const removeItem = <T,>(items: T[], index: number) => {
    items.splice(index, 1);
};

const goBack = () => {
    activeStep.value = Math.max(1, activeStep.value - 1);
};

/**
 * The amount fields are plain text inputs, so people reasonably type "25,000"
 * or "PHP 25,000". The server validates these as numeric, so strip the
 * formatting before posting instead of failing the whole submission.
 */
const toNumeric = (value: string) => {
    const cleaned = String(value ?? '').replace(/[^0-9.-]/g, '');

    return cleaned === '' || Number.isNaN(Number(cleaned)) ? null : cleaned;
};

const submitOnboarding = () => {
    isSaving.value = true;
    submitError.value = null;

    router.post(
        route('onboarding.store'),
        {
            accounts: accounts.value.map((account) => ({ ...account, balance: toNumeric(account.balance) ?? '0' })),
            income_sources: incomeSources.value.map((source) => ({ ...source, amount: toNumeric(source.amount) })),
            recurring_expenses: bills.value.map((bill) => ({ ...bill, amount: toNumeric(bill.amount) })),
            spending_plans: spendingPlans.value.map((plan) => ({ ...plan, amount: toNumeric(plan.amount) })),
            savings_goals: goals.value.map((goal) => ({
                ...goal,
                target: toNumeric(goal.target),
                monthly: toNumeric(goal.monthly),
            })),
        },
        {
            // Without this a rejected submission just re-renders this page and
            // looks like the button did nothing.
            onError: (errors) => {
                submitError.value = Object.values(errors)[0] ?? 'We could not save your setup. Please check your entries and try again.';
            },
            onFinish: () => {
                isSaving.value = false;
            },
        },
    );
};

const goNext = () => {
    if (!canContinue.value) return;

    if (activeStep.value === steps.length) {
        submitOnboarding();
        return;
    }

    activeStep.value += 1;
};
</script>

<template>
    <Head title="Onboarding" />

    <main class="min-h-screen bg-background text-foreground">
        <div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col gap-8 px-4 py-6 sm:px-6 lg:px-8">
            <header class="flex items-center justify-between">
                <a :href="route('home')" class="text-lg font-semibold tracking-tight text-foreground"> PeraFlow </a>
                <p class="text-sm text-muted-foreground">Everything here is optional except your first account, and all of it is editable later.</p>
            </header>

            <Card v-if="alreadySetUp" class="self-center">
                <CardHeader>
                    <CardTitle class="text-2xl">You're already set up</CardTitle>
                    <CardDescription class="mt-2 text-base">
                        Everything you entered here lives in Settings now, where you can edit, disable or remove any of it.
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex flex-wrap gap-3">
                    <Button as="a" :href="route('accounts.index')">Open financial setup</Button>
                    <Button as="a" variant="outline" :href="route('dashboard')">Go to Today</Button>
                </CardContent>
            </Card>

            <section v-else class="flex flex-1 flex-col gap-8">
                <div class="space-y-6">
                    <div class="max-w-3xl">
                        <p class="text-sm font-medium text-primary">{{ currentStep.eyebrow }} of 5</p>
                        <h1 class="mt-2 text-3xl font-semibold tracking-tight">Set up your first forecast</h1>
                        <p class="mt-3 text-sm leading-6 text-muted-foreground">
                            Start with what you know today. PeraFlow works best when your accounts, income, bills, spending, and goals are
                            user-defined.
                        </p>
                    </div>

                    <div class="h-2 rounded-full bg-muted">
                        <div class="h-2 rounded-full bg-primary transition-all" :style="{ width: progressWidth }" />
                    </div>

                    <Stepper v-model="activeStep" class="grid w-full grid-cols-5 gap-2">
                        <StepperItem v-for="item in steps" :key="item.step" :step="item.step" class="group relative min-w-0">
                            <StepperTrigger class="flex w-full flex-col items-center gap-2 rounded-md px-1 py-2 text-center sm:px-2">
                                <StepperIndicator
                                    class="bg-muted text-muted-foreground group-data-[state=active]:bg-primary group-data-[state=completed]:bg-primary group-data-[state=active]:text-primary-foreground group-data-[state=completed]:text-primary-foreground"
                                >
                                    <component :is="item.icon" class="size-4" />
                                </StepperIndicator>
                                <div class="min-w-0">
                                    <StepperTitle class="truncate text-xs sm:text-sm">{{ item.title }}</StepperTitle>
                                    <p class="hidden text-xs text-muted-foreground sm:block">
                                        {{ item.optional ? 'Optional' : 'Required' }}
                                    </p>
                                </div>
                            </StepperTrigger>
                            <StepperSeparator
                                v-if="item.step !== steps[steps.length - 1]?.step"
                                class="absolute left-[calc(50%+24px)] right-[calc(-50%+24px)] top-7 hidden h-px bg-border group-data-[state=completed]:bg-primary sm:block"
                            />
                        </StepperItem>
                    </Stepper>
                </div>

                <Card class="self-stretch">
                    <CardHeader class="gap-3">
                        <div class="flex size-11 items-center justify-center rounded-md bg-primary/10 text-primary">
                            <component :is="currentStep.icon" class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-2xl">{{ currentStep.heading }}</CardTitle>
                            <CardDescription class="mt-2 text-base">{{ currentStep.description }}</CardDescription>
                        </div>
                    </CardHeader>

                    <CardContent class="space-y-6">
                        <div v-if="activeStep === 1" class="space-y-6">
                            <div>
                                <h2 class="text-sm font-medium">Popular</h2>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <Button
                                        v-for="type in accountTypes.slice(0, 3)"
                                        :key="type"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="chooseAccountType(type)"
                                    >
                                        {{ type }}
                                    </Button>
                                </div>
                                <h2 class="mt-5 text-sm font-medium">Other</h2>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <Button
                                        v-for="type in accountTypes.slice(3)"
                                        :key="type"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="chooseAccountType(type)"
                                    >
                                        {{ type }}
                                    </Button>
                                </div>
                            </div>

                            <div class="grid gap-3 rounded-md border p-4 md:grid-cols-[1fr_1fr_120px_auto]">
                                <div class="space-y-2">
                                    <Label for="account-type">Type</Label>
                                    <Select v-model="accountForm.type">
                                        <SelectTrigger id="account-type" class="w-full">
                                            <SelectValue placeholder="Select account type" />
                                        </SelectTrigger>

                                        <SelectContent>
                                            <SelectItem v-for="type in accountTypes" :key="type" :value="type">
                                                {{ type }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div class="space-y-2">
                                    <Label for="account-name">Name</Label>
                                    <Input id="account-name" v-model="accountForm.name" placeholder="Add Account" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="account-balance">Balance</Label>
                                    <Input id="account-balance" v-model="accountForm.balance" placeholder="25000" />
                                </div>
                                <div class="flex items-end">
                                    <Button type="button" class="w-full" @click="addAccount">
                                        <Plus />
                                        Add
                                    </Button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <h2 class="text-sm font-medium">Accounts & wallets</h2>
                                <p v-if="!accounts.length" class="rounded-md border border-dashed px-4 py-6 text-sm text-muted-foreground">
                                    Add at least one account or wallet to start your forecast.
                                </p>
                                <div v-else class="divide-y rounded-md border">
                                    <div
                                        v-for="(account, index) in accounts"
                                        :key="`${account.name}-${index}`"
                                        class="flex items-center justify-between gap-4 px-4 py-3"
                                    >
                                        <div>
                                            <p class="font-medium">{{ account.name }}</p>
                                            <p class="text-xs text-muted-foreground">{{ account.type }}</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <p class="text-sm font-medium">{{ formatMoney(account.balance) }}</p>
                                            <Button type="button" variant="ghost" size="icon" @click="startEditAccount(index)">
                                                <Pencil />
                                            </Button>
                                            <Button type="button" variant="ghost" size="icon" @click="removeItem(accounts, index)">
                                                <X />
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <EditItem
                                v-model:open="isAccountEditOpen"
                                :item="editingAccount"
                                :types="accountTypes"
                                title="Edit account"
                                description="Update the type, name, or balance of this account."
                                @save="saveAccountEdit"
                            />
                        </div>

                        <div v-else-if="activeStep === 2" class="space-y-6">
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    v-for="type in incomeTypes"
                                    :key="type"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="
                                        incomeForm.type = type;
                                        incomeForm.name = type;
                                    "
                                >
                                    {{ type }}
                                </Button>
                            </div>

                            <div class="grid gap-3 rounded-md border p-4 md:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="income-name">What's it called?</Label>
                                    <Input id="income-name" v-model="incomeForm.name" placeholder="Freelance work" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="income-amount">How much?</Label>
                                    <Input id="income-amount" v-model="incomeForm.amount" placeholder="15000" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="income-frequency">How often?</Label>
                                    <Select v-model="incomeForm.frequency">
                                        <SelectTrigger id="income-frequency" class="w-full">
                                            <SelectValue placeholder="Select frequency" />
                                        </SelectTrigger>

                                        <SelectContent>
                                            <SelectItem v-for="option in incomeFrequencies" :key="option" :value="option">
                                                {{ option }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div v-if="incomeForm.frequency === 'Weekly'" class="space-y-2">
                                    <Label for="income-weekly-day">What day does it arrive?</Label>
                                    <Select v-model="incomeTiming.weeklyDay">
                                        <SelectTrigger id="income-weekly-day" class="w-full">
                                            <SelectValue placeholder="Select weekday" />
                                        </SelectTrigger>

                                        <SelectContent>
                                            <SelectItem v-for="day in weekdays" :key="day" :value="day">
                                                {{ day }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div v-else-if="incomeForm.frequency === 'Every 2 weeks'" class="space-y-2">
                                    <Label for="income-next-pay-date">Next expected arrival</Label>
                                    <Input id="income-next-pay-date" v-model="incomeTiming.nextPayDate" type="date" />
                                </div>

                                <div v-else-if="incomeForm.frequency === 'Twice a month'" class="grid gap-3 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <Label for="income-first-day">First day</Label>
                                        <Input
                                            id="income-first-day"
                                            v-model="incomeTiming.firstDay"
                                            type="number"
                                            min="1"
                                            max="31"
                                            placeholder="15"
                                        />
                                    </div>
                                    <div class="space-y-2">
                                        <Label for="income-second-day">Second day</Label>
                                        <Input
                                            id="income-second-day"
                                            v-model="incomeTiming.secondDay"
                                            type="number"
                                            min="1"
                                            max="31"
                                            placeholder="30"
                                        />
                                    </div>
                                </div>

                                <div v-else-if="incomeForm.frequency === 'Monthly'" class="space-y-2">
                                    <Label for="income-monthly-day">What day of the month?</Label>
                                    <Input
                                        id="income-monthly-day"
                                        v-model="incomeTiming.monthlyDay"
                                        type="number"
                                        min="1"
                                        max="31"
                                        placeholder="15"
                                    />
                                </div>

                                <div v-else class="space-y-2">
                                    <Label for="income-notes">Schedule notes</Label>
                                    <Input id="income-notes" v-model="incomeTiming.notes" placeholder="Whenever clients pay invoices" />
                                </div>

                                <div class="rounded-md border border-dashed p-3">
                                    <label class="flex items-center gap-2 text-sm font-medium">
                                        <Checkbox v-model="incomeForm.variable" />
                                        Amount changes each time
                                    </label>
                                    <p class="mt-1 text-xs text-muted-foreground">
                                        Use this for freelance, commission, business, or any income where the amount is not always the same.
                                    </p>
                                </div>
                                <div class="flex justify-end">
                                    <Button type="button" @click="addIncome">
                                        <Plus />
                                        Add income
                                    </Button>
                                </div>
                            </div>

                            <div v-if="incomeSources.length" class="space-y-2">
                                <h2 class="text-sm font-medium">Income sources</h2>
                                <div class="grid gap-2">
                                    <div
                                        v-for="(income, index) in incomeSources"
                                        :key="`${income.name}-${index}`"
                                        class="flex items-center justify-between gap-4 rounded-md border px-4 py-3"
                                    >
                                        <div>
                                            <p class="font-medium">{{ income.name }}</p>
                                            <p class="text-xs text-muted-foreground">PHP {{ income.amount || '0.00' }} - {{ income.frequency }}</p>
                                        </div>
                                        <Button type="button" variant="ghost" size="icon" @click="removeItem(incomeSources, index)">
                                            <X />
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else-if="activeStep === 3" class="space-y-6">
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    v-for="type in billTypes"
                                    :key="type"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="
                                        billForm.category = type;
                                        billForm.name = type;
                                    "
                                >
                                    {{ type }}
                                </Button>
                            </div>

                            <div class="grid gap-3 rounded-md border p-4 md:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="bill-name">What do you call it?</Label>
                                    <Input id="bill-name" v-model="billForm.name" placeholder="Internet" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="bill-amount">{{ billForm.variable ? 'Average amount' : 'How much?' }}</Label>
                                    <Input
                                        id="bill-amount"
                                        v-model="billForm.amount"
                                        :placeholder="billForm.variable ? 'e.g. 1500' : '1299'"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="bill-due">When is it due?</Label>
                                    <Input id="bill-due" v-model="billForm.due" placeholder="Every month on the 3rd" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="bill-category">Category</Label>
                                    <Select v-model="billForm.category" id="bill-category">
                                        <SelectTrigger id="bill-type" class="w-full">
                                            <SelectValue placeholder="Select bill category" />
                                        </SelectTrigger>

                                        <SelectContent>
                                            <SelectItem v-for="type in billTypes" :key="type" :value="type">{{ type }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div class="rounded-md border border-dashed p-3 md:col-span-2">
                                    <label class="flex items-center gap-2 text-sm font-medium">
                                        <input v-model="billForm.variable" type="checkbox" class="rounded border-input" />
                                        Amount changes each month
                                    </label>
                                    <p class="mt-1 text-xs text-muted-foreground">
                                        Use this for bills like electricity or water where the amount isn't fixed. Enter your typical or average
                                        amount so PeraFlow can still reserve for it.
                                    </p>
                                </div>
                                <div class="flex justify-end md:col-span-2">
                                    <Button type="button" @click="addBill">
                                        <Plus />
                                        Add bill
                                    </Button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <h2 class="text-sm font-medium">Recurring bills</h2>
                                <p v-if="!bills.length" class="rounded-md border border-dashed px-4 py-6 text-sm text-muted-foreground">
                                    No recurring bills yet.
                                </p>
                                <div v-else class="grid gap-2">
                                    <div
                                        v-for="(bill, index) in bills"
                                        :key="`${bill.name}-${index}`"
                                        class="flex items-center justify-between gap-4 rounded-md border px-4 py-3"
                                    >
                                        <div>
                                            <p class="font-medium">
                                                {{ bill.name }}
                                                <span v-if="bill.variable" class="text-xs font-normal text-muted-foreground">(varies monthly)</span>
                                            </p>
                                            <p class="text-xs text-muted-foreground">{{ bill.due }} - {{ bill.category }}</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <p class="text-sm font-medium">
                                                <span v-if="bill.variable">~</span>PHP {{ bill.amount || '0.00' }}
                                            </p>
                                            <Button type="button" variant="ghost" size="icon" @click="removeItem(bills, index)">
                                                <X />
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else-if="activeStep === 4" class="space-y-6">
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    v-for="type in spendingTypes"
                                    :key="type"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="spendingForm.name = type"
                                >
                                    {{ type }}
                                </Button>
                            </div>

                            <div class="grid gap-3 rounded-md border p-4 md:grid-cols-[1fr_140px_160px_auto]">
                                <div class="space-y-2">
                                    <Label for="spending-name">Plan for</Label>
                                    <Input id="spending-name" v-model="spendingForm.name" placeholder="Groceries" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="spending-amount">Amount</Label>
                                    <Input id="spending-amount" v-model="spendingForm.amount" placeholder="3200" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="spending-frequency">Frequency</Label>
                                    <Select v-model="spendingForm.frequency">
                                        <SelectTrigger id="spending-frequency" class="w-full">
                                            <SelectValue placeholder="Select frequency" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="option in budgetFrequencies" :key="option" :value="option">
                                                {{ option }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div class="flex items-end">
                                    <Button type="button" class="w-full" @click="addSpendingPlan">
                                        <Plus />
                                        Add
                                    </Button>
                                </div>
                            </div>

                            <div v-if="spendingPlans.length" class="grid gap-2">
                                <div
                                    v-for="(plan, index) in spendingPlans"
                                    :key="`${plan.name}-${index}`"
                                    class="flex items-center justify-between gap-4 rounded-md border px-4 py-3"
                                >
                                    <div>
                                        <p class="font-medium">{{ plan.name }}</p>
                                        <p class="text-xs text-muted-foreground">PHP {{ plan.amount || '0.00' }} - {{ plan.frequency }}</p>
                                    </div>
                                    <Button type="button" variant="ghost" size="icon" @click="removeItem(spendingPlans, index)">
                                        <X />
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <div v-else class="space-y-6">
                            <div class="flex flex-wrap gap-2">
                                <Button v-for="type in goalTypes" :key="type" type="button" variant="outline" size="sm" @click="goalForm.name = type">
                                    {{ type }}
                                </Button>
                            </div>

                            <div class="grid gap-3 rounded-md border p-4 md:grid-cols-[1fr_140px_160px_auto]">
                                <div class="space-y-2">
                                    <Label for="goal-name">Goal</Label>
                                    <Input id="goal-name" v-model="goalForm.name" placeholder="Emergency fund" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="goal-target">Target</Label>
                                    <Input id="goal-target" v-model="goalForm.target" placeholder="150000" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="goal-monthly">Set aside</Label>
                                    <Input id="goal-monthly" v-model="goalForm.monthly" placeholder="5000" />
                                </div>
                                <div class="flex items-end">
                                    <Button type="button" class="w-full" @click="addGoal">
                                        <Plus />
                                        Add
                                    </Button>
                                </div>
                            </div>

                            <div v-if="goals.length" class="space-y-2">
                                <h2 class="text-sm font-medium">Your goals</h2>
                                <div class="grid gap-2">
                                    <div
                                        v-for="(goal, index) in goals"
                                        :key="`${goal.name}-${index}`"
                                        class="flex items-center justify-between gap-4 rounded-md border px-4 py-3"
                                    >
                                        <div>
                                            <p class="font-medium">{{ goal.name }}</p>
                                            <p class="text-xs text-muted-foreground">
                                                Target PHP {{ goal.target || '0.00' }} - Set aside {{ goal.monthly || 'when possible' }}
                                            </p>
                                        </div>
                                        <Button type="button" variant="ghost" size="icon" @click="removeItem(goals, index)">
                                            <X />
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p v-if="submitError" class="rounded-md border border-destructive/50 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                            {{ submitError }}
                        </p>

                        <div class="flex flex-col-reverse gap-3 border-t pt-6 sm:flex-row sm:items-center sm:justify-between">
                            <Button type="button" variant="outline" :disabled="activeStep === 1" @click="goBack">
                                <ArrowLeft />
                                Back
                            </Button>

                            <div class="flex flex-col gap-3 sm:flex-row">
                                <Button v-if="currentStep.optional" type="button" variant="ghost" :disabled="isSaving" @click="goNext">
                                    I'll add this later
                                </Button>
                                <Button
                                    v-if="activeStep > 1 && activeStep < steps.length"
                                    type="button"
                                    variant="ghost"
                                    :disabled="isSaving"
                                    @click="submitOnboarding"
                                >
                                    Finish now
                                </Button>
                                <Button type="button" :disabled="isSaving || !canContinue" @click="goNext">
                                    {{ isSaving ? 'Saving...' : activeStep === steps.length ? 'Finish setup' : 'Continue' }}
                                    <ArrowRight />
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </section>
        </div>
    </main>
</template>
