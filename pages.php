<?php

function page_home(): void {
    $auth = !empty($_SESSION['username']);
    echo layout_head('Главная');
    echo layout_nav($auth);
    ?>
    <div class="card">
      <h1>PHP Sessions Demo</h1>
      <p style="color:#555;line-height:1.6;margin-bottom:1rem">
        Веб-приложение на PHP-сессиях без базы данных.<br>
        Пользователи хранятся в <code>/tmp/users.json</code>.
      </p>
      <?php if ($auth): ?>
        <a href="/profile" class="btn">Открыть профиль</a>
        <form method="post" action="/logout" style="margin-top:.6rem">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-danger">Выйти</button>
        </form>
      <?php else: ?>
        <a href="/login" class="btn">Войти</a>
        <a href="/register" class="btn btn-green">Регистрация</a>
      <?php endif; ?>
    </div>
    <?php
    echo layout_foot();
}

function page_register(): void {
    if (!empty($_SESSION['username'])) redirect('/profile');

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = clean($_POST['username'] ?? '');
        $email    = clean($_POST['email']    ?? '');
        $password =        $_POST['password'] ?? '';

        if ($username === '' || $email === '' || $password === '') {
            $error = 'Все поля обязательны.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Некорректный e-mail.';
        } elseif (strlen($password) < 6) {
            $error = 'Пароль — минимум 6 символов.';
        } elseif (find_by_username($username) !== null) {
            $error = 'Имя пользователя уже занято.';
        } elseif (find_by_email($email) !== null) {
            $error = 'E-mail уже зарегистрирован.';
        } else {
            $users   = load_users();
            $users[] = [
                'username' => $username,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_BCRYPT),
            ];
            save_users($users);
            redirect('/login?registered=1');
        }
    }

    echo layout_head('Регистрация');
    echo layout_nav(false);
    ?>
    <div class="card">
      <h1>Регистрация</h1>
      <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
      <form method="post" action="/register">
        <?= csrf_field() ?>
        <label>Имя пользователя</label>
        <input type="text" name="username" value="<?= h($_POST['username'] ?? '') ?>" required autofocus>
        <label>E-mail</label>
        <input type="email" name="email" value="<?= h($_POST['email'] ?? '') ?>" required>
        <label>Пароль (мин. 6 символов)</label>
        <input type="password" name="password" required>
        <button type="submit">Зарегистрироваться</button>
      </form>
      <p class="link">Уже есть аккаунт? <a href="/login">Войти</a></p>
    </div>
    <?php
    echo layout_foot();
}

function page_login(): void {
    if (!empty($_SESSION['username'])) redirect('/profile');

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = clean($_POST['username'] ?? '');
        $password =        $_POST['password'] ?? '';
        $user     = find_by_username($username);

        if ($user === null || !password_verify($password, $user['password'])) {
            $error = 'Неверное имя пользователя или пароль.';
            error_log("[login] Failed for: {$username}");
        } else {
            session_regenerate_id(true);
            $_SESSION['username'] = $user['username'];
            $_SESSION['email']    = $user['email'];
            redirect('/profile');
        }
    }

    echo layout_head('Вход');
    echo layout_nav(false);
    ?>
    <div class="card">
      <h1>Вход в систему</h1>
      <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">Регистрация успешна! Войдите.</div>
      <?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
      <form method="post" action="/login">
        <?= csrf_field() ?>
        <label>Имя пользователя</label>
        <input type="text" name="username" value="<?= h($_POST['username'] ?? '') ?>" required autofocus>
        <label>Пароль</label>
        <input type="password" name="password" required>
        <button type="submit">Войти</button>
      </form>
      <p class="link">Нет аккаунта? <a href="/register">Зарегистрироваться</a></p>
    </div>
    <?php
    echo layout_foot();
}

function page_profile(): void {
    require_auth();
    $username = $_SESSION['username'];
    $email    = $_SESSION['email'];
    $pwError  = '';
    $pwOk     = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
        if (!csrf_verify()) {
            $pwError = 'Недействительный CSRF-токен.';
            error_log("[profile] CSRF mismatch for: {$username}");
        } else {
            $oldPw  = $_POST['old_password']  ?? '';
            $newPw  = $_POST['new_password']  ?? '';
            $newPw2 = $_POST['new_password2'] ?? '';
            $user   = find_by_username($username);

            if (!password_verify($oldPw, $user['password'])) {
                $pwError = 'Текущий пароль неверен.';
            } elseif (strlen($newPw) < 6) {
                $pwError = 'Новый пароль — минимум 6 символов.';
            } elseif ($newPw !== $newPw2) {
                $pwError = 'Новый пароль и подтверждение не совпадают.';
            } else {
                update_password($username, password_hash($newPw, PASSWORD_BCRYPT));
                unset($_SESSION['csrf_token']);
                $pwOk = 'Пароль успешно изменён.';
            }
        }
    }

    echo layout_head('Профиль');
    echo layout_nav(true);
    ?>
    <div class="card">
      <h1>Профиль</h1>
      <div class="info-row"><span>Имя пользователя</span><strong><?= h($username) ?></strong></div>
      <div class="info-row" style="margin-bottom:1.5rem"><span>E-mail</span><span><?= h($email) ?></span></div>

      <hr>
      <h1 style="font-size:1.15rem;margin-bottom:.5rem">Изменить пароль</h1>
      <?php if ($pwError): ?><div class="alert alert-error"><?= h($pwError) ?></div><?php endif; ?>
      <?php if ($pwOk):    ?><div class="alert alert-success"><?= h($pwOk) ?></div><?php endif; ?>
      <form method="post" action="/profile">
        <?= csrf_field() ?>
        <input type="hidden" name="change_password" value="1">
        <label>Текущий пароль</label>
        <input type="password" name="old_password" required>
        <label>Новый пароль</label>
        <input type="password" name="new_password" required>
        <label>Подтвердите новый пароль</label>
        <input type="password" name="new_password2" required>
        <button type="submit">Сменить пароль</button>
      </form>

      <hr>
      <form method="post" action="/logout">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-danger">Выйти из аккаунта</button>
      </form>
    </div>
    <?php
    echo layout_foot();
}

function page_logout(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
        error_log("[logout] CSRF mismatch");
        redirect('/profile');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    redirect('/');
}
