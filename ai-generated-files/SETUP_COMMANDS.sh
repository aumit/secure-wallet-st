#!/usr/bin/env bash
# =============================================================
# Secure Wallet — Project Setup Commands
# Run each section manually or source this file in your shell.
# =============================================================

set -e

# ─────────────────────────────────────────────────────────────
# 1. BACKEND SETUP (CodeIgniter 4)
# ─────────────────────────────────────────────────────────────

# 1a. Create a new CI4 project via Composer
composer create-project codeigniter4/appstarter secure-wallet-backend
cd secure-wallet-backend

# 1b. Install JWT library
composer require firebase/php-jwt

# 1c. Copy source files from this repository into place
#     (app/Controllers, app/Models, app/Services, app/Filters, app/Libraries, app/Config)
#     — see project file tree

# 1d. Configure environment
cp .env.example .env
# Edit .env: set DB credentials, JWT_SECRET, etc.

# 1e. Import database schema and seed data
mysql -u root -p < ../docs/schema.sql

# 1f. Start the development server
php spark serve

# ─────────────────────────────────────────────────────────────
# 2. FRONTEND SETUP (Angular 17)
# ─────────────────────────────────────────────────────────────

cd ..

# 2a. Install Angular CLI globally (if not already installed)
npm install -g @angular/cli

# 2b. Create Angular application
ng new secure-wallet-frontend --style=scss --routing=true --skip-git
cd secure-wallet-frontend

# 2c. Generate core files
ng generate service core/services/api
ng generate interceptor core/interceptors/auth
ng generate guard core/guards/auth

# 2d. Generate feature components
ng generate component features/auth/login --skip-tests
ng generate component features/users/users --skip-tests
ng generate component features/wallet/wallet --skip-tests
ng generate component features/transactions/transactions --skip-tests

# 2e. Copy source files into generated scaffolding
#     — see project file tree for contents

# 2f. Install dependencies (already included in package.json)
npm install

# 2g. Start the development server
ng serve
#   → App available at http://localhost:4200
