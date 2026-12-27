# PeraFlow

**Your money, mapped to payday.** A personal money planner that answers one question: how much can I safely spend today?

![PeraFlow](docs/cover.png)

PeraFlow maps your salary days, bills, budgets and savings goals onto a 90-day timeline. Money for what's coming is set aside first, so the number you see each morning is what you can actually spend before your next income.

> Status: in development.

## Features

- **Today:** one number, what's safe to spend until your next payday
- **"Can I buy this?":** checks a purchase against payday, not just your current balance
- **Timeline:** the next 90 days of income, bills, budgets and goals, with the balance each one leaves
- **Quick add:** log spending in seconds; pick a bill and the details fill in
- **Activity:** every transaction in one place
- **Onboarding** that sets up accounts, income, bills, budgets and goals
- Multiple currencies

## Tech stack

Laravel 12 · Vue 3 · Inertia · TypeScript · Tailwind CSS · Pest · SQLite

## Run it locally

Requirements: PHP 8.2+, Composer, Node.js 20+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
composer run dev
```

## Tests

```bash
php artisan test
```
