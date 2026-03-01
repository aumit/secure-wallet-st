import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';

/**
 * ApiService
 *
 * Central HTTP service. All API calls go through here.
 * Components must never call HttpClient directly.
 */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly baseUrl = environment.apiUrl;

  constructor(private http: HttpClient) {}

  // --------------------------------------------------------------------------
  // Auth
  // --------------------------------------------------------------------------

  login(email: string, password: string): Observable<any> {
    return this.http.post(`${this.baseUrl}/login`, { email, password });
  }

  // --------------------------------------------------------------------------
  // Users
  // --------------------------------------------------------------------------

  getUsers(page = 1): Observable<any> {
    const params = new HttpParams().set('page', page);
    return this.http.get(`${this.baseUrl}/users`, { params });
  }

  // --------------------------------------------------------------------------
  // Wallet
  // --------------------------------------------------------------------------

  getBalance(userId: number): Observable<any> {
    return this.http.get(`${this.baseUrl}/wallet/${userId}`);
  }

  credit(userId: number, amount: number): Observable<any> {
    return this.http.post(`${this.baseUrl}/wallet/credit`, { userId, amount });
  }

  debit(userId: number, amount: number): Observable<any> {
    return this.http.post(`${this.baseUrl}/wallet/debit`, { userId, amount });
  }

  getTransactions(userId: number, page = 1): Observable<any> {
    const params = new HttpParams().set('page', page);
    return this.http.get(`${this.baseUrl}/wallet/${userId}/transactions`, { params });
  }
}
