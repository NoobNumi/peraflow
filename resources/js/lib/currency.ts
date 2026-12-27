import { usePage } from '@inertiajs/vue3';

const formatters = new Map<string, Intl.NumberFormat>();

const locales: Record<string, string> = {
    PHP: 'en-PH',
    USD: 'en-US',
    EUR: 'de-DE',
    GBP: 'en-GB',
    SGD: 'en-SG',
    AUD: 'en-AU',
    JPY: 'ja-JP',
};

function formatterFor(currency: string): Intl.NumberFormat {
    let formatter = formatters.get(currency);

    if (!formatter) {
        formatter = new Intl.NumberFormat(locales[currency] ?? 'en-US', {
            style: 'currency',
            currency,
            // Yen has no minor unit, so let Intl decide rather than forcing 2.
            maximumFractionDigits: currency === 'JPY' ? 0 : 2,
            minimumFractionDigits: currency === 'JPY' ? 0 : 2,
        });
        formatters.set(currency, formatter);
    }

    return formatter;
}

/**
 * The currency the user chose in Settings, shared on every Inertia response.
 */
function currentCurrency(): string {
    try {
        return (usePage().props.currency as string) || 'PHP';
    } catch {
        return 'PHP';
    }
}

export function formatCurrency(amount: number | string | null | undefined, currency?: string): string {
    const value = typeof amount === 'string' ? parseFloat(amount) : (amount ?? 0);

    return formatterFor(currency ?? currentCurrency()).format(Number.isFinite(value) ? value : 0);
}

/**
 * Whole-peso version for headline figures where cents are noise.
 */
export function formatCurrencyShort(amount: number | string | null | undefined, currency?: string): string {
    const value = typeof amount === 'string' ? parseFloat(amount) : (amount ?? 0);
    const code = currency ?? currentCurrency();

    return new Intl.NumberFormat(locales[code] ?? 'en-US', {
        style: 'currency',
        currency: code,
        maximumFractionDigits: 0,
    }).format(Number.isFinite(value) ? value : 0);
}
