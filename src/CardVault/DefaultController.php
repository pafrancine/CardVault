<?php
declare(strict_types=1);

namespace App\CardVault;

use Twig\Environment;

final class DefaultController extends Controller
{
    public function __construct(
        Environment $twig,
        UserSession $session,
        Authentication $auth,
        private readonly BinderRepository $binders,
    ) {
        parent::__construct($twig, $session, $auth);
    }

    public function homepage(): Response
    {
        return $this->render('home.html.twig', [
            'stats' => $this->binders->stats(),
            'newest' => $this->binders->search('', '', new NewestFirstOrdering(), null, 6, 0),
            'valuable' => $this->binders->search('', '', new HighestValueOrdering(), null, 3, 0),
        ]);
    }

    public function error(string $message, int $status): Response
    {
        return $this->render('error.html.twig', [
            'message' => $message,
            'status' => $status,
            'title' => match ($status) {
                400 => 'Bad request',
                403 => 'Not allowed',
                404 => 'Not found',
                405 => 'Method not allowed',
                422 => 'Invalid input',
                default => 'Something went wrong',
            },
        ], $status);
    }
}
