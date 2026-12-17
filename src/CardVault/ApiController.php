<?php
declare(strict_types=1);

namespace App\CardVault;

use Twig\Environment;

/**
 * Read-only JSON endpoints. They share the repositories with the HTML pages,
 * so search, sort and pagination can never disagree.
 *
 *   index.php?action=api-binders&q=bolt&set=MH3&sort=value&page=1
 *   index.php?action=api-binder&id=3
 */
final class ApiController extends Controller
{
    public function __construct(
        Environment $twig,
        UserSession $session,
        Authentication $auth,
        private readonly BinderRepository $binders,
        private readonly CardRepository $cards,
    ) {
        parent::__construct($twig, $session, $auth);
    }

    public function binders(string $keyword, string $set, BinderOrdering $ordering, int $page): Response
    {
        $total = $this->binders->count($keyword, $set, null);
        $paginator = new Paginator($total, BinderController::PER_PAGE, $page);
        $binders = $this->binders->search($keyword, $set, $ordering, null, $paginator->perPage, $paginator->offset());

        return Response::json([
            'data' => array_map(static fn (Binder $binder): array => $binder->toArray(), $binders),
            'meta' => [
                'page' => $paginator->page,
                'pages' => $paginator->pages,
                'per_page' => $paginator->perPage,
                'total' => $paginator->total,
                'sort' => $ordering->key(),
                'q' => $keyword,
                'set' => $set,
            ],
        ]);
    }

    public function binder(int $id): Response
    {
        $binder = $this->binders->find($id)
            ?? throw new RecordNotFoundException('That binder does not exist.');
        $cards = $this->cards->findByBinder($id, '', CardSort::NAME, 1000, 0);

        return Response::json([
            'data' => $binder->toArray() + [
                'cards' => array_map(static fn (Card $card): array => $card->toArray(), $cards),
            ],
        ]);
    }
}
