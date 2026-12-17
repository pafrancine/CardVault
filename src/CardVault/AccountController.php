<?php
declare(strict_types=1);

namespace App\CardVault;

use Psr\Log\LoggerInterface;
use Twig\Environment;

/**
 * Register, log in, log out, and the "My vault" page.
 */
final class AccountController extends Controller
{
    public function __construct(
        Environment $twig,
        UserSession $session,
        Authentication $auth,
        private readonly UserRepository $users,
        private readonly BinderRepository $binders,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct($twig, $session, $auth);
    }

    public function showRegister(): Response
    {
        if ($this->auth->user() !== null) {
            return $this->redirectTo('account');
        }
        return $this->render('account/register.html.twig');
    }

    public function register(array $post): Response
    {
        $this->requireCsrfToken($post);

        $username = RequestInput::text($post['username'] ?? null);
        $email = RequestInput::text($post['email'] ?? null);
        $password = is_string($post['password'] ?? null) ? $post['password'] : '';
        $confirmation = is_string($post['password_confirmation'] ?? null) ? $post['password_confirmation'] : '';
        $values = ['username' => $username, 'email' => $email];
        $errors = [];

        if ($username === '') {
            $errors['username'] = 'Choose a username.';
        } elseif (mb_strlen($username) < User::USERNAME_MIN || mb_strlen($username) > User::USERNAME_MAX) {
            $errors['username'] = 'Use ' . User::USERNAME_MIN . ' to ' . User::USERNAME_MAX . ' characters.';
        } elseif (preg_match('/^[A-Za-z0-9_]+$/', $username) !== 1) {
            $errors['username'] = 'Use only letters, numbers and underscores.';
        } elseif ($this->users->usernameExists($username)) {
            $errors['username'] = 'That username is already taken.';
        }

        if ($email === '') {
            $errors['email'] = 'Enter your email address.';
        } elseif (mb_strlen($email) > User::EMAIL_MAX || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->users->emailExists($email)) {
            $errors['email'] = 'An account with that email already exists.';
        }

        if ($password === '') {
            $errors['password'] = 'Choose a password.';
        } elseif (mb_strlen($password) < User::PASSWORD_MIN) {
            $errors['password'] = 'Use at least ' . User::PASSWORD_MIN . ' characters.';
        }

        if ($confirmation !== $password) {
            $errors['password_confirmation'] = 'The two passwords do not match.';
        }

        if ($errors !== []) {
            $this->logger->warning('Registration rejected.', ['username' => $username, 'fields' => array_keys($errors)]);
            return $this->render('account/register.html.twig', ['errors' => $errors, 'values' => $values], 422);
        }

        try {
            $user = User::register($username, $email, $password);
        } catch (CardVaultValidationException $error) {
            // The model is the last line of defence; the checks above should already have caught this.
            $this->logger->warning('Registration rejected by the model.', ['username' => $username, 'reason' => $error::class]);
            return $this->render('account/register.html.twig', [
                'errors' => ['username' => $error->getMessage()],
                'values' => $values,
            ], 422);
        }

        $id = $this->users->insert($user);
        $account = $this->users->find($id);
        if ($account === null) {
            throw new RecordNotFoundException('The new account could not be loaded.');
        }

        $this->auth->login($account);
        $this->logger->info('Account registered.', ['user_id' => $id, 'username' => $account->username]);
        $this->session->notice('Welcome to the vault, ' . $account->username . '! Your account is ready.');

        return Response::redirect($this->session->pullIntended() ?? Application::path('account'));
    }

    public function showLogin(): Response
    {
        if ($this->auth->user() !== null) {
            return $this->redirectTo('account');
        }
        return $this->render('account/login.html.twig');
    }

    public function login(array $post): Response
    {
        $this->requireCsrfToken($post);

        $login = RequestInput::text($post['login'] ?? null);
        $password = is_string($post['password'] ?? null) ? $post['password'] : '';
        $errors = [];

        if ($login === '') {
            $errors['login'] = 'Enter your username or email.';
        }
        if ($password === '') {
            $errors['password'] = 'Enter your password.';
        }
        if ($errors === [] && $this->auth->attempt($login, $password) === null) {
            $errors['login'] = 'We could not find an account with that username/email and password.';
        }

        if ($errors !== []) {
            return $this->render('account/login.html.twig', [
                'errors' => $errors,
                'values' => ['login' => $login],
            ], 422);
        }

        $this->session->notice('You are logged in.');
        return Response::redirect($this->session->pullIntended() ?? Application::path('account'));
    }

    public function logout(array $post): Response
    {
        $this->requireCsrfToken($post);
        $this->auth->logout();
        $this->session->notice('You have been logged out.');
        return $this->redirectTo('home');
    }

    /** The logged-in user's own binders and totals. */
    public function vault(): Response
    {
        $user = $this->requireUser('account');
        $binders = $this->binders->findByOwner((int) $user->id);

        $totals = ['cards' => 0, 'copies' => 0, 'value' => 0.0];
        foreach ($binders as $binder) {
            $totals['cards'] += $binder->cardCount;
            $totals['copies'] += $binder->totalQuantity;
            $totals['value'] += $binder->totalValue;
        }

        return $this->render('account/vault.html.twig', ['binders' => $binders, 'totals' => $totals]);
    }
}
