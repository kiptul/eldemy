import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Observable, BehaviorSubject, from } from 'rxjs';
import { tap } from 'rxjs/operators';
import { environment } from '../../environments/environment';
import { Capacitor, CapacitorHttp } from '@capacitor/core';

export type AiTutorCharacterId = 'nara' | 'raka';

export interface AiTutorMessage {
  role: 'user' | 'assistant';
  content: string;
}

export interface AiTutorResponse {
  success: boolean;
  data: {
    reply: string;
    remaining_messages: number;
  };
}

@Injectable({
  providedIn: 'root',
})
export class ApiService {
  private http = inject(HttpClient);

  private apiUrl = environment.apiUrl;
  private userSubject = new BehaviorSubject<any>(null);
  public user$ = this.userSubject.asObservable();

  private getHeaders(): { headers: HttpHeaders } {
    const token = localStorage.getItem('token') || '';
    return {
      headers: new HttpHeaders({
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      }),
    };
  }

  login(nis: string, password: string): Observable<any> {
    return this.http.post(`${this.apiUrl}/login`, { nis, password }, {
      headers: new HttpHeaders({ 'Accept': 'application/json', 'Content-Type': 'application/json' })
    });
  }

  loginEmail(email: string, password: string): Observable<any> {
    return this.http.post(`${this.apiUrl}/login-email`, { email, password }, {
      headers: new HttpHeaders({ 'Accept': 'application/json', 'Content-Type': 'application/json' })
    });
  }
  // ===== Sekolah =====
  getBeranda(): Observable<any> {
    return this.http.get(`${this.apiUrl}/beranda`, this.getHeaders());
  }

  getMapelSaya(): Observable<any> {
    return this.http.get(`${this.apiUrl}/mapel-saya`, this.getHeaders());
  }

  getMapelDetail(id: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/mapel/${id}`, this.getHeaders());
  }

  kumpulTugas(tugasId: number, formData: FormData): Observable<any> {
    const token = localStorage.getItem('token') || '';
    return this.http.post(`${this.apiUrl}/tugas/${tugasId}/kumpul`, formData, {
      headers: new HttpHeaders({ Authorization: `Bearer ${token}`, Accept: 'application/json' })
    });
  }

  register(name: string, email: string, password: string): Observable<any> {
    return this.http.post(`${this.apiUrl}/register`, { name, email, password }, {
      headers: new HttpHeaders({ 'Accept': 'application/json', 'Content-Type': 'application/json' })
    });
  }

  googleLogin(tokens: { accessToken?: string; idToken?: string }): Observable<any> {
    const payload: any = {};
    if (tokens.accessToken) payload.access_token = tokens.accessToken;
    if (tokens.idToken) payload.id_token = tokens.idToken;

    const url = `${this.apiUrl}/auth/google`;
    const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };

    // Di perangkat native request ini ditembakkan tepat setelah WebView kembali
    // dari activity Google, dan XHR yang sedang jalan bisa ikut dibatalkan
    // (gejalanya: "status 0"). CapacitorHttp berjalan di luar WebView sehingga
    // tidak terpengaruh. Hanya endpoint ini yang dialihkan -- upload FormData
    // dan unduhan blob tetap lewat HttpClient.
    if (Capacitor.isNativePlatform()) {
      return from(
        CapacitorHttp.post({ url, headers, data: payload }).then((res) => {
          if (res.status >= 200 && res.status < 300) return res.data;
          throw { status: res.status, error: res.data };
        })
      );
    }

    return this.http.post(url, payload, { headers: new HttpHeaders(headers) });
  }

  getUserProfile(): Observable<any> {
    return this.http.get(`${this.apiUrl}/user`, this.getHeaders()).pipe(
      tap((res: any) => {
        if (res && res.success) {
          this.userSubject.next(res.data);
        }
      })
    );
  }

  logout(): Observable<any> {
    return this.http.post(`${this.apiUrl}/logout`, {}, this.getHeaders());
  }

  updateNickname(nickname: string): Observable<any> {
    return this.http.put(`${this.apiUrl}/user/nickname`, { nickname }, this.getHeaders());
  }

  deleteAccount(): Observable<any> {
    return this.http.delete(`${this.apiUrl}/user`, this.getHeaders());
  }

  changePassword(currentPassword: string, newPassword: string): Observable<any> {
    return this.http.put(`${this.apiUrl}/user/password`, {
      current_password: currentPassword,
      new_password: newPassword
    }, this.getHeaders());
  }

  getCourses(): Observable<any> {
    return this.http.get(`${this.apiUrl}/courses`, this.getHeaders());
  }

  getCourseDetail(id: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/courses/${id}`, this.getHeaders());
  }

  buyCourse(id: number): Observable<any> {
    return this.http.post(
      `${this.apiUrl}/courses/${id}/buy`,
      {},
      this.getHeaders(),
    );
  }

  checkoutProcess(payload: any): Observable<any> {
    return this.http.post(
      `${this.apiUrl}/checkout`,
      payload,
      this.getHeaders(),
    );
  }
  getMyCourses(): Observable<any> {
    return this.http.get(`${this.apiUrl}/my-courses`, this.getHeaders());
  }

  getCourseProgress(id: number): Observable<any> {
    return this.http.get(
      `${this.apiUrl}/courses/${id}/progress`,
      this.getHeaders(),
    );
  }

  markMaterialAsCompleted(materialId: number): Observable<any> {
    return this.http.post(
      `${this.apiUrl}/materials/${materialId}/complete`,
      {},
      this.getHeaders(),
    );
  }
  getQuiz(courseId: number): Observable<any> {
    return this.http.get(
      `${this.apiUrl}/courses/${courseId}/quiz`,
      this.getHeaders(),
    );
  }

  submitQuiz(quizId: number, answers: any): Observable<any> {
    return this.http.post(
      `${this.apiUrl}/quizzes/${quizId}/submit`,
      { answers },
      this.getHeaders(),
    );
  }

  checkQuizAnswer(
    quizId: number,
    questionIndex: number,
    answer: string,
  ): Observable<any> {
    return this.http.post(
      `${this.apiUrl}/quizzes/${quizId}/check`,
      { question_index: questionIndex, answer },
      this.getHeaders(),
    );
  }

  getCertificate(courseId: number): Observable<any> {
    return this.http.get(
      `${this.apiUrl}/courses/${courseId}/certificate`,
      this.getHeaders(),
    );
  }

  downloadCertificatePdf(courseId: number): Observable<Blob> {
    const token = localStorage.getItem('token') || '';
    return this.http.get(
      `${this.apiUrl}/courses/${courseId}/certificate/download`,
      {
        headers: new HttpHeaders({
          Authorization: `Bearer ${token}`,
          Accept: 'application/pdf',
        }),
        responseType: 'blob',
      }
    );
  }

  getQuizByMaterial(materialId: number): Observable<any> {
    return this.http.get(
      `${this.apiUrl}/materials/${materialId}/quiz`,
      this.getHeaders(),
    );
  }

  checkTransactionStatus(orderId: string): Observable<any> {
    return this.http.post(
      `${this.apiUrl}/checkout/status`,
      { order_id: orderId },
      this.getHeaders(),
    );
  }

  updateProfile(formData: FormData): Observable<any> {
    const token = localStorage.getItem('token') || '';
    return this.http.post(
      `${this.apiUrl}/user/profile`,
      formData,
      {
        headers: new HttpHeaders({
          Authorization: `Bearer ${token}`,
          Accept: 'application/json'
        })
      }
    ).pipe(
      tap((res: any) => {
        if (res && res.success) {
          this.userSubject.next(res.data);
        }
      })
    );
  }

  // Notifications
  getNotifications(): Observable<any> {
    return this.http.get(`${this.apiUrl}/notifications`, this.getHeaders());
  }

  markNotificationAsRead(id: number): Observable<any> {
    return this.http.put(`${this.apiUrl}/notifications/${id}/read`, {}, this.getHeaders());
  }

  markAllNotificationsAsRead(): Observable<any> {
    return this.http.put(`${this.apiUrl}/notifications/read-all`, {}, this.getHeaders());
  }

  sendAiTutorMessage(
    characterId: AiTutorCharacterId,
    message: string,
    history: AiTutorMessage[],
  ): Observable<AiTutorResponse> {
    return this.http.post<AiTutorResponse>(
      `${this.apiUrl}/ai-tutor/chat`,
      {
        character_id: characterId,
        message,
        history,
      },
      this.getHeaders(),
    );
  }
}
