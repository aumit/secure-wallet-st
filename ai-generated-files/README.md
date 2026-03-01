# 💳 Secure Wallet API + Mini UI

A full-stack wallet application with a **CodeIgniter 4** REST API backend and an **Angular 17** frontend. Designed with clean layered architecture, transactional safety, and JWT authentication.

---

## Table of Contents

1. [Architecture](#architecture)
2. [Tech Stack](#tech-stack)
3. [Setup Steps](#setup-steps)
4. [API Endpoints](#api-endpoints)
5. [Project Structure](#project-structure)
6. [Key Design Decisions](#key-design-decisions)
7. [Assumptions](#assumptions)

---

## Architecture

```
HTTP Request
     │
     ▼
┌──────────────┐
│  Controller  │  ← HTTP only: validation, route params, JSON response
└──────┬───────┘
       │
       ▼
┌──────────────┐
│   Service    │  ← ALL business logic, DB transactions, domain rules
└──────┬───────┘
       │
       ▼
┌──────────────┐
│    Model     │  ← DB queries only, no logic
└──────┬───────┘
       │
       ▼
┌──────────────┐
│   Database   │  MySQL 8
└──────────────┘
```

### Angular

```
Component (UI only)
     │
     ▼
ApiService (HTTP, state)
     │
     ▼
AuthInterceptor (attaches JWT)
     │
     ▼
Backend API
```

---

## Tech Stack

| Layer     | Technology            |
|-----------|-----------------------|
| Backend   | CodeIgniter 4 (PHP 8.1+) |
| Frontend  | Angular 17            |
| Database  | MySQL 8               |
| Auth      | JWT (firebase/php-jwt)|

---

## Setup Steps

### Prerequisites

- PHP 8.1+ with `intl`, `mbstring`, `curl` extensions
- Composer
- Node.js 18+ and npm
- MySQL 8
- Angular CLI (`npm install -g @angular/cli`)

### Backend

```bash
# 1. Create CI4 project
composer create-project codeigniter4/appstarter backend
cd backend

# 2. Install JWT library
composer require firebase/php-jwt

# 3. Copy source files (Controllers, Models, Services, Filters, Libraries, Config)

# 4. Configure environment
cp .env.example .env
# Edit .env: database credentials, JWT_SECRET

# 5. Create DB and seed data
mysql -u root -p < ../docs/schema.sql

# 6. Start server
php spark serve
# → http://localhost:8080
```

### Frontend

```bash
# 1. Create Angular app
ng new frontend --style=scss --routing=true
cd frontend

# 2. Copy source files from project

# 3. Install dependencies
npm install

# 4. Start dev server
ng serve
# → http://localhost:4200
```

---

## API Endpoints

All protected endpoints require `Authorization: Bearer <token>` header.

### Authentication

| Method | Endpoint     | Auth | Description         |
|--------|-------------|------|---------------------|
| POST   | `/api/login` | No   | Login, receive JWT  |

**Request body:**
```json
{ "email": "alice@example.com", "password": "password123" }
```

**Response:**
```json
{
  "success": true,
  "data": {
    "token": "eyJ...",
    "user": { "id": 1, "name": "Alice Johnson", "email": "alice@example.com" }
  },
  "message": "Login successful."
}
```

### Users (read-only)

| Method | Endpoint           | Auth | Description              |
|--------|-------------------|------|--------------------------|
| GET    | `/api/users?page=1` | Yes  | Paginated user list       |

### Wallet

| Method | Endpoint                              | Auth | Description               |
|--------|--------------------------------------|------|---------------------------|
| GET    | `/api/wallet/{userId}`               | Yes  | Get balance               |
| POST   | `/api/wallet/credit`                 | Yes  | Add funds                 |
| POST   | `/api/wallet/debit`                  | Yes  | Withdraw funds            |
| GET    | `/api/wallet/{userId}/transactions?page=1` | Yes | Transaction history  |

**Credit/Debit body:**
```json
{ "userId": 1, "amount": 100.00 }
```

### Standard Response Format

```json
// Success
{ "success": true, "data": {}, "message": "" }

// Error
{ "success": false, "message": "Error description" }
```

### HTTP Status Codes

| Code | Meaning              |
|------|----------------------|
| 200  | OK                   |
| 401  | Unauthenticated      |
| 404  | Resource not found   |
| 422  | Validation / business logic error |
| 500  | Server error         |

---

## Project Structure

```
secure-wallet/
├── backend/
│   └── app/
│       ├── Config/
│       │   ├── Filters.php          # Registers JwtAuthFilter alias
│       │   └── Routes.php           # All API routes
│       ├── Controllers/API/
│       │   ├── AuthController.php   # POST /api/login
│       │   ├── UserController.php   # GET /api/users
│       │   └── WalletController.php # Wallet endpoints
│       ├── Filters/
│       │   └── JwtAuthFilter.php    # JWT middleware
│       ├── Libraries/
│       │   └── JwtService.php       # Token generation & validation
│       ├── Models/
│       │   ├── UserModel.php
│       │   ├── WalletModel.php
│       │   └── TransactionModel.php
│       └── Services/
│           └── WalletService.php    # All wallet business logic
├── frontend/src/app/
│   ├── core/
│   │   ├── services/api.service.ts
│   │   ├── interceptors/auth.interceptor.ts
│   │   └── guards/auth.guard.ts
│   └── features/
│       ├── auth/login.component.*
│       ├── users/users.component.*
│       ├── wallet/wallet.component.*
│       └── transactions/transactions.component.*
└── docs/
    ├── schema.sql
    ├── postman_collection.json
    └── SETUP_COMMANDS.sh
```

---

## Key Design Decisions

### Transaction Safety (Critical)

All wallet mutations (`credit` and `debit`) use a two-level safety mechanism:

1. **`SELECT ... FOR UPDATE`** — locks the wallet row for the duration of the DB transaction, preventing race conditions when multiple requests arrive simultaneously for the same user.

2. **`transBegin` / `transCommit` / `transRollback`** — ensures atomicity. If updating the balance succeeds but recording the transaction fails (or vice versa), the entire operation is rolled back. The wallet will never be in an inconsistent state.

### No Negative Balances

`WalletService::debit()` checks `balance < amount` before updating. If insufficient funds, a `RuntimeException` is thrown and the DB transaction is rolled back before any changes are written.

### JWT Middleware

`JwtAuthFilter` is registered as a filter alias and applied via route group in `Routes.php`. All wallet and user routes are protected. The `/api/login` route is explicitly excluded.

### Layered Responsibility

- Controllers: HTTP parsing, input validation, delegates to service, formats response
- Services: all business logic and transaction management
- Models: raw DB access only — no conditionals, no math
- Angular Components: render data, handle forms, call services only

---

## Assumptions

1. **One wallet per user** — enforced by a unique index on `wallets.user_id`.
2. **All amounts in USD** — no multi-currency support.
3. **Password hashing** — bcrypt via PHP's `password_hash()`. Seed passwords are `password123`.
4. **JWT stored in localStorage** — acceptable for a mini UI; for production consider `httpOnly` cookies.
5. **No refresh tokens** — tokens expire after 1 hour (configurable via `JWT_EXPIRY` env var).
6. **Users cannot self-register** — seeded via SQL; auth is login-only.
7. **MySQL InnoDB engine required** — for `SELECT ... FOR UPDATE` row-level locking.
8. **CORS** — configure CI4's `Config/Cors.php` for your frontend origin in production.

---

## Seed Credentials

| Email                  | Password     |
|------------------------|-------------|
| alice@example.com      | password123  |
| bob@example.com        | password123  |
| carol@example.com      | password123  |
| dave@example.com       | password123  |
| eve@example.com        | password123  |
