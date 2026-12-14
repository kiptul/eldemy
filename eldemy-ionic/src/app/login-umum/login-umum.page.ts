import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule } from '@ionic/angular';
import { Router } from '@angular/router';
import { retry } from 'rxjs';
import { ApiService } from '../services/api.service';
import { GoogleAuthService } from '../services/google-auth.service';
import { addIcons } from 'ionicons';
import { mailOutline, lockClosedOutline, eyeOutline, eyeOffOutline, schoolOutline, logoGoogle, chevronForwardOutline } from 'ionicons/icons';

@Component({
  selector: 'app-login-umum',
  standalone: true,
  imports: [IonicModule, CommonModule, FormsModule],
  template: `
    <ion-content [fullscreen]="true" style="--background: transparent;">
      <!-- Background ikonik Eldemy -->
      <div class="background-container"></div>
      <div class="bg-tint"></div>

      <!-- Aset 3D: bola pink mengambang -->
      <div class="sphere sphere-a"></div>
      <div class="sphere sphere-b"></div>

      <div class="page-wrapper">
        <div class="spacer"></div>

        <div class="panel-scene">
          <div class="bottom-overlay">
            <!-- Chip logo 3D melayang di bibir panel -->
            <div class="logo-chip">
              <img src="assets/images/Logo/logo apk.png" alt="Logo Eldemy" />
            </div>

            <div class="brand-section">
              <h1 class="logo-text">Eldemy</h1>
              <p class="tagline">Masuk untuk mulai belajar</p>
            </div>

            <div class="input-group">
              <ion-icon name="mail-outline"></ion-icon>
              <input type="email" [(ngModel)]="email" placeholder="Email" autocomplete="email" />
            </div>
            <div class="input-group">
              <ion-icon name="lock-closed-outline"></ion-icon>
              <input [type]="showPassword ? 'text' : 'password'" [(ngModel)]="password" placeholder="Kata sandi" (keyup.enter)="doLogin()" />
              <button type="button" class="eye-toggle" (click)="showPassword = !showPassword" [attr.aria-label]="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                <ion-icon [name]="showPassword ? 'eye-off-outline' : 'eye-outline'"></ion-icon>
              </button>
            </div>

            <div class="error-banner" *ngIf="errorMsg">{{ errorMsg }}</div>

            <button class="btn-masuk" (click)="doLogin()" [disabled]="isLoading">
              {{ isLoading ? 'Memproses...' : 'Masuk' }} <span class="arrow" *ngIf="!isLoading">&#8594;</span>
            </button>

            <div class="divider"><span>atau</span></div>

            <button class="btn-google" (click)="loginGoogle()" [disabled]="isLoading">
              <ion-icon name="logo-google"></ion-icon> Lanjutkan dengan Google
            </button>

            <div class="siswa-card" (click)="keLoginSiswa()">
              <div class="ic"><ion-icon name="school-outline"></ion-icon></div>
              <div class="txt">
                <b>Siswa sekolah?</b>
                <span>Masuk pakai NIS dari sekolahmu</span>
              </div>
              <ion-icon name="chevron-forward-outline" class="arrow-ic"></ion-icon>
            </div>

            <p class="daftar-link">Belum punya akun? <b (click)="keRegister()">Daftar</b></p>
          </div>
        </div>
      </div>
    </ion-content>
  `,
  styles: [`
    /* Soft-3D glass pink Eldemy — konsisten dengan login siswa */
    .background-container {
      position: fixed; inset: 0;
      background: url("/assets/images/backgrounds/Eldemy-welcome-bg.jpeg") no-repeat center center / cover;
      z-index: -2;
    }
    .bg-tint {
      position: fixed; inset: 0; z-index: -1; pointer-events: none;
      background: linear-gradient(180deg, rgba(255,235,243,0.35) 0%, rgba(255,235,243,0.05) 45%, rgba(46,12,28,0.25) 100%);
    }
    .sphere {
      position: fixed; border-radius: 50%; z-index: 1; pointer-events: none;
      background: radial-gradient(circle at 30% 27%, #ffe1ec 0%, #f78bb0 38%, #f06292 60%, #a12655 88%, #6d1738 100%);
      box-shadow: inset -8px -12px 22px rgba(80,12,40,0.35), 0 18px 32px rgba(201,47,107,0.35);
    }
    .sphere::after {
      content: ''; position: absolute; top: 16%; left: 20%; width: 22%; height: 14%;
      border-radius: 50%; background: rgba(255,255,255,0.85); filter: blur(2.5px); transform: rotate(-24deg);
    }
    .sphere-a { width: 86px; height: 86px; top: 8%; right: -22px; animation: floatSphere 8s ease-in-out infinite; }
    .sphere-b { width: 46px; height: 46px; top: 21%; left: 6%; opacity: .9; animation: floatSphere 6.5s ease-in-out infinite -2.5s; }
    .page-wrapper { min-height: 100vh; display: flex; flex-direction: column; justify-content: flex-end; }
    .spacer { flex: 1; }
    .panel-scene { perspective: 1100px; }
    .bottom-overlay {
      position: relative;
      background: linear-gradient(165deg, rgba(58,16,36,0.88) 0%, rgba(30,7,19,0.95) 100%);
      backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
      border-top-left-radius: 38px; border-top-right-radius: 38px;
      border-top: 1.5px solid rgba(255,255,255,0.16);
      padding: 50px 28px 20px; display: flex; flex-direction: column;
      transform-origin: bottom center;
      box-shadow: 0 -28px 70px rgba(201,47,107,0.35), 0 -6px 24px rgba(240,98,146,0.22);
      animation: sheetIn3d 0.85s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .logo-chip {
      position: absolute; top: -36px; left: 50%; transform: translateX(-50%);
      width: 72px; height: 72px; border-radius: 22px;
      background: rgba(255,255,255,0.94); border: 2px solid rgba(255,255,255,1);
      display: flex; align-items: center; justify-content: center; padding: 10px; box-sizing: border-box;
      box-shadow: inset 0 2px 0 rgba(255,255,255,1), inset 0 -6px 12px rgba(240,98,146,0.14),
                  0 18px 34px rgba(146,33,80,0.42), 0 8px 16px rgba(240,98,146,0.28);
      animation: chipFloat 5.5s ease-in-out infinite;
    }
    .logo-chip img { width: 100%; height: 100%; object-fit: contain; }
    .brand-section { text-align: center; margin-bottom: 20px; }
    .error-banner {
      background: rgba(229, 57, 53, 0.18); border: 1px solid rgba(229, 57, 53, 0.45);
      color: #ff8a80; font-family: 'Inter', sans-serif; font-size: 13px; font-weight: 600;
      border-radius: 14px; padding: 11px 14px; margin-bottom: 12px; text-align: center;
    }
    .logo-text {
      font-family: 'Outfit', 'Inter', sans-serif; font-weight: 800; font-size: 2.4rem;
      color: #fff; margin: 0; letter-spacing: -1px; text-shadow: 0 4px 14px rgba(0,0,0,0.35);
    }
    .tagline { font-family: 'Inter', sans-serif; color: #dcb6c8; font-size: 0.9rem; margin-top: 5px; }
    .input-group {
      position: relative; display: flex; align-items: center; gap: 10px;
      background: rgba(255,255,255,0.09); border: 1.5px solid rgba(255,255,255,0.14);
      border-radius: 18px; padding: 0 4px 0 16px; margin-bottom: 12px; min-height: 50px;
      box-shadow: inset 0 3px 8px rgba(0,0,0,0.35);
      transition: border-color .25s ease, background .25s ease, box-shadow .25s ease;
      backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
    }
    .input-group:focus-within {
      border-color: #f06292; background: rgba(255,255,255,0.13);
      box-shadow: inset 0 3px 8px rgba(0,0,0,0.3), 0 0 0 3.5px rgba(240,98,146,0.28);
    }
    .input-group ion-icon { color: #f78bb0; font-size: 18px; flex-shrink: 0; }
    .input-group input {
      flex: 1; border: 0; outline: 0; padding: 15px 0; font-size: 14.5px;
      font-family: 'Inter', sans-serif; font-weight: 600; background: transparent; color: #fff;
    }
    .input-group input::placeholder { color: #c9a2b5; font-weight: 500; }
    .eye-toggle {
      width: 46px; height: 46px; display: flex; align-items: center; justify-content: center;
      background: transparent; border: none; color: #dcb6c8; cursor: pointer; border-radius: 50%;
      flex-shrink: 0;
    }
    .eye-toggle:active { color: #f06292; }
    .eye-toggle ion-icon { font-size: 18px; }
    .btn-masuk {
      width: 100%; min-height: 52px;
      background: linear-gradient(180deg, #f77ba3 0%, #f06292 45%, #d84a7b 100%);
      color: #fff; border: none;
      box-shadow: inset 0 2px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(146,33,80,0.45),
                  0 12px 26px rgba(201,47,107,0.5), 0 4px 10px rgba(201,47,107,0.35);
      padding: 15px; border-radius: 28px; font-size: 1.02rem; font-weight: 800; font-family: 'Inter', sans-serif;
      letter-spacing: .3px;
      display: flex; justify-content: center; align-items: center; gap: 8px; cursor: pointer; margin-top: 4px;
      transition: transform .15s ease, box-shadow .15s ease;
    }
    .btn-masuk:active {
      transform: translateY(3px);
      box-shadow: inset 0 2px 0 rgba(255,255,255,0.3), inset 0 -1px 0 rgba(146,33,80,0.4),
                  0 5px 14px rgba(201,47,107,0.4);
    }
    .btn-masuk:disabled { opacity: .65; }
    .btn-masuk .arrow { font-weight: 400; }
    .divider { display: flex; align-items: center; gap: 12px; margin: 14px 0; color: #c9a2b5; font-size: 12.5px; font-family: 'Inter', sans-serif; }
    .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: rgba(255,255,255,0.14); }
    .btn-google {
      width: 100%; min-height: 48px; display: flex; align-items: center; justify-content: center; gap: 10px;
      background: rgba(255,255,255,0.1); border: 1.5px solid rgba(255,255,255,0.16);
      border-radius: 28px; padding: 13px; font-weight: 600; font-size: 14.5px; font-family: 'Inter', sans-serif; color: #fff; cursor: pointer;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.18), 0 6px 16px rgba(0,0,0,0.25);
      backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
      transition: transform .15s ease;
    }
    .btn-google ion-icon { font-size: 18px; }
    .btn-google:active { transform: translateY(2px); }
    .btn-google:disabled { opacity: .6; }
    .siswa-card {
      display: flex; align-items: center; gap: 14px; margin-top: 16px;
      background: rgba(240,98,146,0.14); border: 1.5px dashed rgba(240,98,146,0.65);
      border-radius: 20px; padding: 13px 16px; cursor: pointer;
      box-shadow: 0 8px 20px rgba(201,47,107,0.18);
      transition: transform .15s ease;
    }
    .siswa-card .ic {
      width: 42px; height: 42px; border-radius: 14px;
      background: radial-gradient(circle at 30% 27%, #f78bb0 0%, #f06292 55%, #c92f6b 100%);
      box-shadow: inset -3px -4px 8px rgba(80,12,40,0.3), 0 6px 12px rgba(201,47,107,0.35);
      display: flex; align-items: center; justify-content: center;
    }
    .siswa-card .ic ion-icon { color: #fff; font-size: 20px; }
    .siswa-card .txt { flex: 1; display: flex; flex-direction: column; }
    .siswa-card .txt b { font-size: 14px; color: #fff; font-family: 'Inter', sans-serif; }
    .siswa-card .txt span { font-size: 12px; color: #dcb6c8; margin-top: 2px; }
    .siswa-card .arrow-ic { color: #f78bb0; }
    .siswa-card:active { transform: scale(0.98); }
    .daftar-link { text-align: center; font-size: 0.85rem; font-family: 'Inter', sans-serif; color: #c9a2b5; margin: 16px 0 2px; padding: 8px 0; }
    .daftar-link b { color: #f78bb0; font-weight: 800; cursor: pointer; padding: 8px; }
    @keyframes sheetIn3d {
      0% { opacity: 0; transform: translateY(70px) rotateX(16deg); }
      100% { opacity: 1; transform: translateY(0) rotateX(0deg); }
    }
    @keyframes chipFloat {
      0%, 100% { transform: translateX(-50%) translateY(0) rotate(-2deg); }
      50% { transform: translateX(-50%) translateY(-7px) rotate(2deg); }
    }
    @keyframes floatSphere {
      0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
      50% { transform: translate3d(9px, -16px, 0) rotate(7deg); }
    }
    @media (prefers-reduced-motion: reduce) {
      .bottom-overlay, .logo-chip, .sphere { animation: none; }
    }
  `]
})
export class LoginUmumPage {
  private api = inject(ApiService);
  private googleAuth = inject(GoogleAuthService);
  private router = inject(Router);

  email = '';
  password = '';
  showPassword = false;
  isLoading = false;
  errorMsg = '';

  constructor() {
    addIcons({ mailOutline, lockClosedOutline, eyeOutline, eyeOffOutline, schoolOutline, logoGoogle, chevronForwardOutline });
  }

  doLogin() {
    if (!this.email || !this.password) { this.errorMsg = 'Isi email dan kata sandi dulu, ya.'; return; }
    this.errorMsg = '';
    this.isLoading = true;
    this.api.loginEmail(this.email.trim(), this.password).subscribe({
      next: (res: any) => {
        this.isLoading = false;
        if (res.success) {
          localStorage.setItem('token', res.token);
          localStorage.setItem('user', JSON.stringify(res.data));
          this.router.navigate(['/tabs/jelajah'], { replaceUrl: true });
        }
      },
      error: (err) => {
        this.isLoading = false;
        this.errorMsg = err?.error?.message || 'Gagal masuk. Periksa email dan kata sandi.';
      },
    });
  }

  async loginGoogle() {
    try {
      this.errorMsg = '';
      this.isLoading = true;
      const tokens = await this.googleAuth.signIn();
      if (!tokens.accessToken && !tokens.idToken) { this.isLoading = false; this.errorMsg = 'Login Google dibatalkan.'; return; }

      // WebView baru kembali dari activity Google; beri jeda agar koneksi
      // tidak ikut dibatalkan saat activity resume (gejalanya: status 0).
      await new Promise((r) => setTimeout(r, 400));

      this.api.googleLogin(tokens).pipe(
        retry({ count: 2, delay: 800 })
      ).subscribe({
        next: (res: any) => {
          this.isLoading = false;
          if (res.success) {
            localStorage.setItem('token', res.access_token || res.token);
            if (res.user || res.data) localStorage.setItem('user', JSON.stringify(res.user || res.data));
            this.router.navigate(['/tabs/jelajah'], { replaceUrl: true });
          }
        },
        error: (err) => {
          this.isLoading = false;
          const detail = err?.error?.message || err?.message || '';
          this.errorMsg = `Login Google gagal di server (${err?.status ?? '?'})` + (detail ? `: ${detail}` : '');
          console.error('[GoogleLogin] server error', err);
        },
      });
    } catch (e: any) {
      this.isLoading = false;
      const detail = e?.message || e?.errorMessage || (typeof e === 'string' ? e : JSON.stringify(e));
      this.errorMsg = `Login Google gagal: ${detail}`;
      console.error('[GoogleLogin] native error', e);
    }
  }

  keRegister() { this.router.navigate(['/register']); }
  keLoginSiswa() { this.router.navigate(['/login-siswa']); }
}
