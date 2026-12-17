<?php
declare(strict_types=1);

namespace App\CardVault;

use PDO;

final class CardRepository
{
    use EscapesLikePatterns;

    private const string COLUMNS = 'id, binder_id, name, set_code, set_name, collector_number, rarity,'
        . ' card_condition, is_foil, quantity, price, notes, created_at, updated_at';

    public function __construct(private readonly PDO $connection)
    {
    }

    public function find(int $id): ?Card
    {
        $statement = $this->connection->prepare('SELECT ' . self::COLUMNS . ' FROM cards WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();
        return $row === false ? null : $this->createCard($row);
    }

    /** @return list<Card> */
    public function findByBinder(int $binderId, string $keyword, CardSort $sort, int $limit, int $offset): array
    {
        [$where, $bindings] = $this->filters($binderId, $keyword);
        $statement = $this->connection->prepare(
            'SELECT ' . self::COLUMNS . ' FROM cards ' . $where
            . ' ORDER BY ' . $sort->orderBy()
            . ' LIMIT :limit OFFSET :offset',
        );
        foreach ($bindings as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $cards = [];
        foreach ($statement->fetchAll() as $row) {
            $cards[] = $this->createCard($row);
        }
        return $cards;
    }

    public function countByBinder(int $binderId, string $keyword): int
    {
        [$where, $bindings] = $this->filters($binderId, $keyword);
        $statement = $this->connection->prepare('SELECT COUNT(*) FROM cards ' . $where);
        foreach ($bindings as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    /**
     * Distinct set codes in the whole vault, for the search box and card form suggestions.
     *
     * @return list<array{set_code: string, set_name: string}>
     */
    public function distinctSets(): array
    {
        $statement = $this->connection->prepare(
            'SELECT set_code, MIN(set_name) AS set_name FROM cards GROUP BY set_code ORDER BY set_code',
        );
        $statement->execute();
        return $statement->fetchAll();
    }

    public function insert(Card $card): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO cards (binder_id, name, set_code, set_name, collector_number, rarity,'
            . ' card_condition, is_foil, quantity, price, notes)'
            . ' VALUES (:binder_id, :name, :set_code, :set_name, :collector_number, :rarity,'
            . ' :card_condition, :is_foil, :quantity, :price, :notes)',
        );
        $statement->bindValue(':binder_id', $card->binderId, PDO::PARAM_INT);
        $this->bindFields($statement, $card);
        $statement->execute();
        return (int) $this->connection->lastInsertId();
    }

    public function update(Card $card): void
    {
        $statement = $this->connection->prepare(
            'UPDATE cards SET name = :name, set_code = :set_code, set_name = :set_name,'
            . ' collector_number = :collector_number, rarity = :rarity, card_condition = :card_condition,'
            . ' is_foil = :is_foil, quantity = :quantity, price = :price, notes = :notes'
            . ' WHERE id = :id',
        );
        $statement->bindValue(':id', $card->id, PDO::PARAM_INT);
        $this->bindFields($statement, $card);
        $statement->execute();
    }

    public function delete(int $id): void
    {
        $statement = $this->connection->prepare('DELETE FROM cards WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    private function bindFields(\PDOStatement $statement, Card $card): void
    {
        $statement->bindValue(':name', $card->name, PDO::PARAM_STR);
        $statement->bindValue(':set_code', $card->setCode, PDO::PARAM_STR);
        $statement->bindValue(':set_name', $card->setName, PDO::PARAM_STR);
        $statement->bindValue(':collector_number', $card->collectorNumber, $card->collectorNumber === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':rarity', $card->rarity->value, PDO::PARAM_STR);
        $statement->bindValue(':card_condition', $card->condition->value, PDO::PARAM_STR);
        $statement->bindValue(':is_foil', $card->isFoil ? 1 : 0, PDO::PARAM_INT);
        $statement->bindValue(':quantity', $card->quantity, PDO::PARAM_INT);
        $statement->bindValue(':price', number_format($card->price, 2, '.', ''), PDO::PARAM_STR);
        $statement->bindValue(':notes', $card->notes, $card->notes === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    }

    /** @return array{0: string, 1: array<string, int|string>} */
    private function filters(int $binderId, string $keyword): array
    {
        $where = 'WHERE binder_id = :binder_id';
        $bindings = [':binder_id' => $binderId];

        if ($keyword !== '') {
            $where .= ' AND (name LIKE :kw1 OR set_code LIKE :kw2 OR set_name LIKE :kw3)';
            foreach ([':kw1', ':kw2', ':kw3'] as $name) {
                $bindings[$name] = $this->containsPattern($keyword);
            }
        }

        return [$where, $bindings];
    }

    private function createCard(array $row): Card
    {
        return new Card(
            (int) $row['binder_id'],
            $row['name'],
            $row['set_code'],
            $row['set_name'],
            $row['collector_number'],
            Rarity::from($row['rarity']),
            CardCondition::from($row['card_condition']),
            (bool) $row['is_foil'],
            (int) $row['quantity'],
            (float) $row['price'],
            $row['notes'],
            (int) $row['id'],
            (string) $row['created_at'],
            (string) $row['updated_at'],
        );
    }
}
