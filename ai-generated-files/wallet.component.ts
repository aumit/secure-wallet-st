import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { ApiService } from '../../core/services/api.service';

/**
 * WalletComponent
 *
 * Dashboard for the logged-in user's wallet.
 * Shows current balance and allows credit/debit operations.
 * All business logic and API calls live in ApiService.
 */
@Component({
  selector: 'app-wallet',
  templateUrl: './wallet.component.html',
  styleUrls: ['./wallet.component.scss'],
})
export class WalletComponent implements OnInit {
  user: any       = null;
  balance: number = 0;
  loading         = false;
  actionMessage   = '';
  actionError     = '';

  creditForm!: FormGroup;
  debitForm!: FormGroup;

  constructor(
    private apiService: ApiService,
    private fb: FormBuilder,
    private router: Router,
  ) {}

  ngOnInit(): void {
    this.user = JSON.parse(localStorage.getItem('user') || '{}');

    this.creditForm = this.fb.group({
      amount: [null, [Validators.required, Validators.min(0.01)]],
    });

    this.debitForm = this.fb.group({
      amount: [null, [Validators.required, Validators.min(0.01)]],
    });

    this.loadBalance();
  }

  loadBalance(): void {
    this.loading = true;
    this.apiService.getBalance(this.user.id).subscribe({
      next:     (res) => { this.balance = res.data.balance; },
      complete: ()    => { this.loading = false; },
    });
  }

  onCredit(): void {
    if (this.creditForm.invalid) return;
    this.resetMessages();

    this.apiService.credit(this.user.id, +this.creditForm.value.amount).subscribe({
      next: (res) => {
        this.balance       = res.data.balance;
        this.actionMessage = `Credited successfully. New balance: ${this.balance}`;
        this.creditForm.reset();
      },
      error: (err) => {
        this.actionError = err.error?.message || 'Credit failed.';
      },
    });
  }

  onDebit(): void {
    if (this.debitForm.invalid) return;
    this.resetMessages();

    this.apiService.debit(this.user.id, +this.debitForm.value.amount).subscribe({
      next: (res) => {
        this.balance       = res.data.balance;
        this.actionMessage = `Debited successfully. New balance: ${this.balance}`;
        this.debitForm.reset();
      },
      error: (err) => {
        this.actionError = err.error?.message || 'Debit failed.';
      },
    });
  }

  viewTransactions(): void {
    this.router.navigate(['/transactions']);
  }

  logout(): void {
    localStorage.clear();
    this.router.navigate(['/login']);
  }

  private resetMessages(): void {
    this.actionMessage = '';
    this.actionError   = '';
  }
}
