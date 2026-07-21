@php
    $isCoursesSection = request()->routeIs('instructor.courses.*')
                     || request()->routeIs('instructor.materials.*')
                     || request()->routeIs('instructor.quizzes.*');
    $isDashboard = request()->routeIs('instructor.dashboard');
    $isStudents  = request()->routeIs('instructor.students.*');
    $user = Auth::user();
    $isMapelCourse = isset($course) && ($course->tipe ?? null) === 'mapel';
    $isLmsMode = $user?->isGuru() || $isMapelCourse;
    $roleText = $isLmsMode ? 'GURU LMS' : ($user?->isAdmin() ? 'ADMIN MODE INSTRUKTUR' : 'INSTRUKTUR');
@endphp

<aside class="sidebar">
    <div class="brand">
        <h2>Eldemy</h2>
        <p>{{ $isLmsMode ? 'LMS Sekolah' : ($user?->isAdmin() ? 'Mode Instruktur' : 'Instruktur Pro') }}</p>
    </div>
    <ul class="nav-menu">
        @if($isLmsMode)
            <li class="nav-item">
                <a href="{{ $user?->isAdmin() ? route('admin.dashboard') : route('guru.dashboard') }}" class="nav-link">
                    <i class="fa-solid fa-border-all"></i> {{ $user?->isAdmin() ? 'Dashboard Admin' : 'Dashboard Guru' }}
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('guru.dashboard') }}" class="nav-link">
                    <i class="fa-solid fa-layer-group"></i> Mapel & Tugas
                </a>
            </li>
            <li class="nav-item">
                <span class="nav-link active">
                    <i class="fa-solid fa-book-open"></i> Materi Mapel
                </span>
            </li>
            @if(isset($course))
                <li class="nav-item">
                    <a href="{{ route('guru.tugas.index', $course->id) }}" class="nav-link">
                        <i class="fa-solid fa-list-check"></i> Tugas Mapel
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('guru.rekap', $course->id) }}" class="nav-link">
                        <i class="fa-solid fa-chart-simple"></i> Rekap Nilai
                    </a>
                </li>
            @endif
        @else
            <li class="nav-item">
                <a href="{{ route('instructor.dashboard') }}"
                   class="nav-link {{ $isDashboard ? 'active' : '' }}">
                    <i class="fa-solid fa-border-all"></i> Beranda
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('instructor.courses.index') }}"
                   class="nav-link {{ $isCoursesSection ? 'active' : '' }}">
                    <i class="fa-solid fa-book-open"></i> Kelola Kursus
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('instructor.students.index') }}"
                   class="nav-link {{ $isStudents ? 'active' : '' }}">
                    <i class="fa-solid fa-user-group"></i> Daftar Peserta
                </a>
            </li>
        @endif
    </ul>

    <div style="margin-top: auto; padding-top: 20px;">
        <form action="{{ route('logout') }}" method="POST" style="margin-bottom: 15px;">
            @csrf
            <button type="submit" class="nav-link" style="width: 100%; border: 0; background: #ffeaea; border-radius: 8px; cursor: pointer; color: #d93025; text-align: left; font-weight: 700; transition: background 0.2s;" onmouseover="this.style.background='#f8d4d4'" onmouseout="this.style.background='#ffeaea'">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar
            </button>
        </form>

        <div style="display: flex; align-items: center; gap: 10px; background: #fff7fb; border:1px solid var(--pink-line); padding: 12px 14px; border-radius: 8px;">
            <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--yellow); display: flex; align-items: center; justify-content: center; font-weight: 800; color: #1A1A1A; font-size: 0.9rem;">
                {{ substr($user->name ?? 'I', 0, 1) }}
            </div>
            <div style="flex: 1; overflow: hidden;">
                <p style="font-size: 0.8rem; font-weight: 700; color: var(--dark); white-space: nowrap; text-overflow: ellipsis; overflow: hidden; margin: 0;">{{ $user->name ?? 'Instruktur' }}</p>
                <p style="font-size: 0.65rem; color: var(--gray-text); margin: 0; font-weight: 600; letter-spacing: 0.3px;">{{ $roleText }}</p>
            </div>
        </div>
    </div>
</aside>
