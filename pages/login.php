<main class="login-layout">
    <section class="login-intro">
        <div class="login-brand"><span class="brand-mark">P</span><strong>PraktikumFlow</strong></div>
        <div class="intro-content">
            <span class="eyebrow light">SISTEM PENGELOLAAN LABORATORIUM</span>
            <h1>Praktikum yang tertata, laboratorium yang siap.</h1>
            <p>Kelola jadwal praktikum dan laporkan kendala laboratorium dalam satu tempat.</p>
        </div>
        <span class="intro-footer">Akses khusus pengelola laboratorium dan ketua asisten.</span>
    </section>
    <section class="login-panel">
        <div class="login-card">
            <div class="login-heading"><span class="eyebrow">SELAMAT DATANG</span><h2>Masuk ke akun Anda</h2><p>Gunakan email dan kata sandi yang terdaftar.</p></div>
            <?php if ($notice): ?><div class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
            <form method="post" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="return_page" value="login">
                <label>Email akun
                    <input type="email" name="email" required autocomplete="username" placeholder="Masukkan email akun">
                    <small class="form-help">Contoh: admin@praktikumflow.local atau namaketua@praktikumflow.local</small>
                </label>
                <div class="password-form-field">
                    <label for="login-password">Kata sandi</label>
                    <div class="password-field">
                        <input id="login-password" type="password" name="password" required minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])[A-Za-z0-9]{8,}" title="Minimal 8 karakter; hanya huruf dan angka, dengan huruf kecil, huruf kapital, dan angka" autocomplete="current-password" placeholder="Masukkan kata sandi">
                        <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" title="Tampilkan kata sandi">
                            <svg class="eye-on" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>
                            <svg class="eye-off" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/><path d="m3 3 18 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        </button>
                    </div>
                    <small class="form-help">Password minimal 8 karakter; hanya boleh huruf dan angka, serta harus mengandung huruf kecil, huruf kapital, dan angka.</small>
                </div>
                <button class="button button-primary button-wide" type="submit">Masuk <span>→</span></button>
            </form>
            <div class="login-note">
                Tidak memiliki akun? Hubungi admin laboratorium.
                <br>Contact admin: <a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=adminlab%40gmail.com" target="_blank" rel="noopener noreferrer">adminlab@gmail.com</a>
            </div>
        </div>
    </section>
</main>
