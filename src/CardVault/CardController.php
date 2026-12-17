<?php
declare(strict_types=1);

namespace App\CardVault;

use Psr\Log\LoggerInterface;
use Twig\Environment;

/**
 * Create, update and delete cards inside a binder. Reading happens on the
 * binder page. A card may only be changed by someone allowed to change its
 * binder, so the same ownership rule applies.
 */
final class CardController extends Controller
{
    public function __construct(
        Environment $twig,
        UserSession $session,
        Authentication $auth,
        private readonly BinderRepository $binders,
        private readonly CardRepository $cards,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct($twig, $session, $auth);
    }

    public function create(int $binderId): Response
    {
        $user = $this->requireUser('card-create', ['id' => $binderId]);
        $binder = $this->findBinder($binderId);
        $this->authorize($user, $binder);

        return $this->form($binder, null, $this->defaultValues(), []);
    }

    public function store(int $binderId, array $post): Response
    {
        $user = $this->requireUser('card-create', ['id' => $binderId]);
        $this->requireCsrfToken($post);
        $binder = $this->findBinder($binderId);
        $this->authorize($user, $binder);

        [$values, $errors, $card] = $this->validate($binderId, $post);
        if ($card === null) {
            return $this->form($binder, null, $values, $errors);
        }

        $id = $this->cards->insert($card);
        $this->logger->info('Card added.', ['card_id' => $id, 'binder_id' => $binderId, 'user_id' => $user->id]);
        $this->session->notice('Card added to ' . $binder->title . '.');

        if (($post['add_another'] ?? null) === '1') {
            return $this->redirectTo('card-create', ['id' => $binderId]);
        }
        return $this->redirectTo('binder', ['id' => $binderId]);
    }

    public function edit(int $id): Response
    {
        $user = $this->requireUser('card-edit', ['id' => $id]);
        $card = $this->findCard($id);
        $binder = $this->findBinder($card->binderId);
        $this->authorize($user, $binder);

        return $this->form($binder, $card, $this->valuesOf($card), []);
    }

    public function update(int $id, array $post): Response
    {
        $user = $this->requireUser('card-edit', ['id' => $id]);
        $this->requireCsrfToken($post);
        $card = $this->findCard($id);
        $binder = $this->findBinder($card->binderId);
        $this->authorize($user, $binder);

        [$values, $errors, $replacement] = $this->validate($card->binderId, $post, $id);
        if ($replacement === null) {
            return $this->form($binder, $card, $values, $errors);
        }

        $this->cards->update($replacement);
        $this->logger->info('Card updated.', ['card_id' => $id, 'binder_id' => $binder->id, 'user_id' => $user->id]);
        $this->session->notice('Card updated.');

        return $this->redirectTo('binder', ['id' => $binder->id]);
    }

    public function destroy(int $id, array $post): Response
    {
        $user = $this->requireUser('account');
        $this->requireCsrfToken($post);
        $card = $this->findCard($id);
        $binder = $this->findBinder($card->binderId);
        $this->authorize($user, $binder);

        $this->cards->delete($id);
        $this->logger->info('Card deleted.', ['card_id' => $id, 'binder_id' => $binder->id, 'user_id' => $user->id]);
        $this->session->notice('Removed ' . $card->name . ' from the binder.');

        return $this->redirectTo('binder', ['id' => $binder->id]);
    }

    private function findBinder(int $id): Binder
    {
        return $this->binders->find($id)
            ?? throw new RecordNotFoundException('That binder does not exist. It may have been deleted.');
    }

    private function findCard(int $id): Card
    {
        return $this->cards->find($id)
            ?? throw new RecordNotFoundException('That card does not exist. It may have been deleted.');
    }

    private function authorize(User $user, Binder $binder): void
    {
        if (!$user->canEdit($binder)) {
            throw new AccessDeniedException('Only the owner of this binder can change its cards.');
        }
    }

    /**
     * Check every field and build the Card. Returns the sticky values, the
     * per-field errors, and the Card (null when anything failed).
     *
     * @return array{0: array<string, string>, 1: array<string, string>, 2: ?Card}
     */
    private function validate(int $binderId, array $post, ?int $id = null): array
    {
        $values = [
            'name' => RequestInput::text($post['name'] ?? null),
            'set_code' => strtoupper(RequestInput::text($post['set_code'] ?? null)),
            'set_name' => RequestInput::text($post['set_name'] ?? null),
            'collector_number' => RequestInput::text($post['collector_number'] ?? null),
            'rarity' => RequestInput::text($post['rarity'] ?? null),
            'card_condition' => RequestInput::text($post['card_condition'] ?? null),
            'is_foil' => ($post['is_foil'] ?? null) === '1' ? '1' : '',
            'quantity' => RequestInput::text($post['quantity'] ?? null),
            'price' => RequestInput::text($post['price'] ?? null),
            'notes' => RequestInput::text($post['notes'] ?? null),
        ];
        $errors = [];

        if ($values['name'] === '') {
            $errors['name'] = 'Enter the card name.';
        } elseif (mb_strlen($values['name']) > Card::NAME_MAX) {
            $errors['name'] = 'Keep the name to ' . Card::NAME_MAX . ' characters or fewer.';
        }

        if ($values['set_code'] === '') {
            $errors['set_code'] = 'Enter the set code.';
        } elseif (preg_match('/^[A-Z0-9]{2,10}$/', $values['set_code']) !== 1) {
            $errors['set_code'] = 'Use 2 to 10 letters or digits, such as MH3.';
        }

        if ($values['set_name'] === '') {
            $errors['set_name'] = 'Enter the set name.';
        } elseif (mb_strlen($values['set_name']) > Card::SET_NAME_MAX) {
            $errors['set_name'] = 'Keep the set name to ' . Card::SET_NAME_MAX . ' characters or fewer.';
        }

        if (mb_strlen($values['collector_number']) > Card::COLLECTOR_NUMBER_MAX) {
            $errors['collector_number'] = 'Keep the collector number to ' . Card::COLLECTOR_NUMBER_MAX . ' characters or fewer.';
        }

        $rarity = Rarity::fromInput($values['rarity']);
        if ($rarity === null) {
            $errors['rarity'] = 'Choose a listed rarity.';
        }

        $condition = CardCondition::fromInput($values['card_condition']);
        if ($condition === null) {
            $errors['card_condition'] = 'Choose a listed condition.';
        }

        $quantity = RequestInput::wholeNumber($values['quantity'], 1, Card::QUANTITY_MAX);
        if ($quantity === null) {
            $errors['quantity'] = 'Enter a whole number from 1 to ' . Card::QUANTITY_MAX . '.';
        }

        $price = RequestInput::money($values['price']);
        if ($price === null) {
            $errors['price'] = 'Enter a dollar amount with up to two decimals, such as 12.50.';
        }

        if (mb_strlen($values['notes']) > Card::NOTES_MAX) {
            $errors['notes'] = 'Keep the notes to ' . Card::NOTES_MAX . ' characters or fewer.';
        }

        $card = null;
        if ($errors === []) {
            try {
                $card = new Card(
                    $binderId,
                    $values['name'],
                    $values['set_code'],
                    $values['set_name'],
                    $values['collector_number'],
                    $rarity,
                    $condition,
                    $values['is_foil'] === '1',
                    $quantity,
                    $price,
                    $values['notes'],
                    $id,
                );
            } catch (CardVaultValidationException $error) {
                // The model is stricter than the form in a way the checks above missed.
                $errors['name'] = $error->getMessage();
            }
        }

        if ($errors !== []) {
            $this->logger->warning('Card input rejected.', ['binder_id' => $binderId, 'fields' => array_keys($errors)]);
        }

        return [$values, $errors, $card];
    }

    private function defaultValues(): array
    {
        return [
            'rarity' => Rarity::DEFAULT->value,
            'card_condition' => CardCondition::DEFAULT->value,
            'quantity' => '1',
        ];
    }

    private function valuesOf(Card $card): array
    {
        return [
            'name' => $card->name,
            'set_code' => $card->setCode,
            'set_name' => $card->setName,
            'collector_number' => $card->collectorNumber ?? '',
            'rarity' => $card->rarity->value,
            'card_condition' => $card->condition->value,
            'is_foil' => $card->isFoil ? '1' : '',
            'quantity' => (string) $card->quantity,
            'price' => number_format($card->price, 2, '.', ''),
            'notes' => $card->notes ?? '',
        ];
    }

    private function form(Binder $binder, ?Card $card, array $values, array $errors): Response
    {
        return $this->render('card/form.html.twig', [
            'binder' => $binder,
            'card' => $card,
            'values' => $values,
            'errors' => $errors,
            'rarities' => Rarity::cases(),
            'conditions' => CardCondition::cases(),
            'sets' => $this->cards->distinctSets(),
        ], $errors === [] ? 200 : 422);
    }
}
