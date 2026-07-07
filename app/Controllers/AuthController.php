<?php

declare(strict_types=1);

class AuthController
{
    private User $users;
    private PasswordResetToken $passwordResetTokens;

    public function __construct(private mysqli $db)
    {
        $this->users = new User($db);
        $this->passwordResetTokens = new PasswordResetToken($db);
    }

    public function showLogin(): void
    {
        render('auth/login', [
            'title' => 'Login',
            'error' => flash('error'),
            'message' => flash('message'),
            'token' => generate_form_token('login'),
        ]);
    }

    public function showForgotPassword(): void
    {
        render('auth/forgot_password', [
            'title' => 'Forgot Password',
            'error' => flash('error'),
            'message' => flash('message'),
            'token' => generate_form_token('forgot-password'),
        ]);
    }

    public function login(): void
    {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $token = trim($_POST['form_token'] ?? '');

        if (!consume_form_token('login', $token)) {
            flash('error', 'That login form has already been submitted. Please try again.');
            redirect('login');
        }

        flash_input(['email' => $email]);

        if ($email === '' || $password === '') {
            flash('error', 'Email and password are required.');
            redirect('login');
        }

        $normalizedEmail = strtolower($email);
        $user = $this->users->findByEmail($normalizedEmail);

        $passwordMatches = false;

        if ($user) {
            $storedPassword = (string) ($user['password'] ?? '');
            $hashInfo = password_get_info($storedPassword);

            if (($hashInfo['algo'] ?? null) !== null && ($hashInfo['algo'] ?? 0) !== 0) {
                $passwordMatches = password_verify($password, $storedPassword);

                if ($passwordMatches && password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                    $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
                }
            } else {
                $passwordMatches = hash_equals($storedPassword, $password);

                if ($passwordMatches) {
                    $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
                }
            }
        }

        if (!$user || !$passwordMatches) {
            flash('error', 'Invalid login credentials.');
            redirect('login');
        }

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        unset($_SESSION['_old_input']);

        flash('message', 'Welcome back, ' . $user['fullname'] . '.');
        redirect($user['role'] === 'admin' ? 'admin-dashboard' : 'dashboard');
    }

    public function sendPasswordResetLink(): void
    {
        $email = trim($_POST['email'] ?? '');
        $token = trim($_POST['form_token'] ?? '');

        if (!consume_form_token('forgot-password', $token)) {
            flash('error', 'That password reset form has already been submitted. Please try again.');
            redirect('forgot-password');
        }

        flash_input(['email' => $email]);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Please enter a valid email address.');
            redirect('forgot-password');
        }

        $normalizedEmail = strtolower($email);
        $user = $this->users->findByEmail($normalizedEmail);

        if ($user) {
            $plainToken = bin2hex(random_bytes(32));
            $expiresAt = time() + (PASSWORD_RESET_TOKEN_MINUTES * 60);
            $this->passwordResetTokens->revokeForUser((int) $user['id']);

            if ($this->passwordResetTokens->create((int) $user['id'], $normalizedEmail, $plainToken, $expiresAt)) {
                $resetUrl = app_url_for_page('reset-password', [
                    'email' => $normalizedEmail,
                    'token' => $plainToken,
                ]);

                $subject = 'TripNaija Password Reset Request';
                $message = implode("\n", [
                    'Hello ' . ($user['fullname'] ?? 'Traveler') . ',',
                    '',
                    'We received a request to reset your TripNaija password.',
                    '',
                    'Reset your password using this secure link:',
                    $resetUrl,
                    '',
                    'This link expires in ' . PASSWORD_RESET_TOKEN_MINUTES . ' minutes.',
                    'If you did not request this reset, you can safely ignore this email.',
                    '',
                    'TripNaija',
                ]);

                $delivery = deliver_email_notification($normalizedEmail, $subject, $message);

                if (($delivery['status'] ?? '') === 'failed') {
                    flash('error', 'We could not send the reset email right now. Please try again.');
                    redirect('forgot-password');
                }

                if (($delivery['status'] ?? '') !== 'sent') {
                    unset($_SESSION['_old_input']);

                    render('auth/forgot_password', [
                        'title' => 'Forgot Password',
                        'error' => flash('error'),
                        'message' => 'Email delivery is not active in this environment, so the generated reset link is shown below for testing.',
                        'token' => generate_form_token('forgot-password'),
                        'resetLink' => $resetUrl,
                        'resetLinkLabel' => 'Open password reset link',
                    ]);

                    return;
                }
            }
        }

        unset($_SESSION['_old_input']);
        flash('message', 'If the email address exists in our system, a password reset link has been sent.');
        redirect('login');
    }

    public function showResetPassword(): void
    {
        $email = trim($_GET['email'] ?? '');
        $token = trim($_GET['token'] ?? '');
        $resetToken = $email !== '' && $token !== '' ? $this->passwordResetTokens->findValidToken($email, $token) : null;

        if (!$resetToken) {
            flash('error', 'That password reset link is invalid or has expired.');
            redirect('forgot-password');
        }

        render('auth/reset_password', [
            'title' => 'Reset Password',
            'error' => flash('error'),
            'message' => flash('message'),
            'token' => generate_form_token('reset-password'),
            'email' => $email,
            'resetToken' => $token,
        ]);
    }

    public function resetPassword(): void
    {
        $email = trim($_POST['email'] ?? '');
        $resetToken = trim($_POST['reset_token'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $formToken = trim($_POST['form_token'] ?? '');

        if (!consume_form_token('reset-password', $formToken)) {
            flash('error', 'That reset form has already been submitted. Please try again.');
            redirect('forgot-password');
        }

        if ($email === '' || $resetToken === '') {
            flash('error', 'Your reset link is missing required information.');
            redirect('forgot-password');
        }

        $tokenRecord = $this->passwordResetTokens->findValidToken($email, $resetToken);

        if (!$tokenRecord) {
            flash('error', 'That password reset link is invalid or has expired.');
            redirect('forgot-password');
        }

        if ($password === '' || $confirmPassword === '') {
            flash('error', 'Please enter and confirm your new password.');
            redirect('reset-password', ['email' => $email, 'token' => $resetToken]);
        }

        $passwordError = password_strength_error($password);

        if ($passwordError !== null) {
            flash('error', $passwordError);
            redirect('reset-password', ['email' => $email, 'token' => $resetToken]);
        }

        if ($password !== $confirmPassword) {
            flash('error', 'Passwords do not match.');
            redirect('reset-password', ['email' => $email, 'token' => $resetToken]);
        }

        $user = $this->users->findByEmail($email);

        if (!$user || (int) $user['id'] !== (int) $tokenRecord['user_id']) {
            flash('error', 'That password reset link is invalid or has expired.');
            redirect('forgot-password');
        }

        $updated = $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));

        if (!$updated) {
            flash('error', 'We could not update your password right now. Please try again.');
            redirect('reset-password', ['email' => $email, 'token' => $resetToken]);
        }

        $this->passwordResetTokens->consume((int) $tokenRecord['id']);
        $this->passwordResetTokens->revokeForUser((int) $user['id']);
        unset($_SESSION['_old_input']);

        flash('message', 'Your password has been updated successfully. Please log in with your new password.');
        redirect('login');
    }

    public function showRegister(): void
    {
        render('auth/register', [
            'title' => 'Register',
            'error' => flash('error'),
            'message' => flash('message'),
            'token' => generate_form_token('register'),
            'genders' => gender_options(),
        ]);
    }

    public function register(): void
    {
        $fullname = trim($_POST['fullname'] ?? '');
        $username = normalize_username((string) ($_POST['username'] ?? ''));
        $email = trim($_POST['email'] ?? '');
        $phoneNumber = trim($_POST['phone_number'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $residentialAddress = trim($_POST['residential_address'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $token = trim($_POST['form_token'] ?? '');

        if (!consume_form_token('register', $token)) {
            flash('error', 'That registration form has already been submitted. Please try again.');
            redirect('register');
        }

        flash_input([
            'fullname' => $fullname,
            'username' => $username,
            'email' => $email,
            'phone_number' => $phoneNumber,
            'gender' => $gender,
            'residential_address' => $residentialAddress,
        ]);

        if (
            $fullname === ''
            || $username === ''
            || $email === ''
            || $phoneNumber === ''
            || $gender === ''
            || $residentialAddress === ''
            || $password === ''
            || $confirmPassword === ''
        ) {
            flash('error', 'Please complete every required registration field.');
            redirect('register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Please enter a valid email address.');
            redirect('register');
        }

        if (!is_valid_username($username)) {
            flash('error', 'Username must be 3 to 30 characters and can only include letters, numbers, dots, underscores, or hyphens.');
            redirect('register');
        }

        if (!is_valid_phone_number($phoneNumber)) {
            flash('error', 'Please enter a valid phone number.');
            redirect('register');
        }

        if (!array_key_exists($gender, gender_options())) {
            flash('error', 'Please choose a valid gender option.');
            redirect('register');
        }

        $passwordError = password_strength_error($password);

        if ($passwordError !== null) {
            flash('error', $passwordError);
            redirect('register');
        }

        if ($password !== $confirmPassword) {
            flash('error', 'Passwords do not match.');
            redirect('register');
        }

        $normalizedEmail = strtolower($email);
        $normalizedPhoneNumber = normalize_phone_number($phoneNumber);

        if ($this->users->findByEmail($normalizedEmail)) {
            flash('error', 'An account with that email already exists.');
            redirect('register');
        }

        if ($this->users->findByUsername($username)) {
            flash('error', 'That username is already in use.');
            redirect('register');
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $created = $this->users->create([
            'fullname' => $fullname,
            'username' => $username,
            'email' => $normalizedEmail,
            'phone_number' => $normalizedPhoneNumber,
            'gender' => $gender,
            'residential_address' => $residentialAddress,
            'password' => $hashedPassword,
            'role' => 'user',
        ]);

        if (!$created) {
            flash('error', 'Registration failed. Please try again.');
            redirect('register');
        }

        unset($_SESSION['_old_input']);
        flash('message', 'Account created successfully. Please log in.');
        redirect('login');
    }
}
