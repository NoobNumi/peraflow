import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

/** An account, income source, bill, budget or goal occurrence on the timeline. */
export type ForecastEventType = 'income' | 'bill' | 'budget' | 'savings';

export interface TimelineEvent {
    type: ForecastEventType;
    direction: 'in' | 'out';
    name: string;
    amount: number;
    is_estimated: boolean;
    date: string;
    date_label: string;
    /** Set when this is the unused part of a budget or contribution already under way. */
    period_label: string | null;
    day_label: string;
    running_balance: number;
    before_next_income: boolean;
}

export interface ForecastSummary {
    available_to_spend: number;
    total_balance: number;
    available_after_reserved: number;
    reserved: number;
    planned_spending: number;
    expected_income: number;
    days_to_cover: number;
    next_income_date: string | null;
    next_income_label: string | null;
    cycle_end_label: string;
    on_track: boolean;
}

export interface TodayView {
    date: string;
    date_label: string;
    events: Array<{
        type: ForecastEventType;
        direction: 'in' | 'out';
        name: string;
        amount: number;
        is_estimated: boolean;
    }>;
}

export interface AccountOption {
    id: number;
    name: string;
    type: string;
    balance: number;
}

export interface GoalOption {
    id: number;
    name: string;
    target: number;
    current: number;
    percent: number;
}

/** One specific payment of a bill, identified by its due date. */
export interface BillOption {
    id: number;
    name: string;
    amount: number;
    due_on: string;
    due_label: string;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    currency: string;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;
