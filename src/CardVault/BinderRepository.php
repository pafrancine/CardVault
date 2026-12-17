<?php
declare(strict_types=1);

namespace App\CardVault;

use PDO;

/**
 * All SQL for binders. Every read joins the owner and aggregates the cards
 * (count, copies, value) so lists and detail pages show totals without
 * extra queries and the totals can never go stale.
 */
final class BinderRepository
{
    use EscapesLikePatterns;

    private const string SELECT = 'SELECT b.id, b.user_id, b.title, b.description, b.created_at, b.updated_at,'
        . ' u.username AS owner_name,'
        . ' COUNT(c.id) AS card_count,'
        . ' COALESCE(SUM(c.quantity), 0) AS total_quantity,'
        . ' COALESCE(SUM(c.quantity * c.price), 0) AS total_value'
        . ' FROM binders b'
        . ' INNER JOIN users u ON u.id = b.user_id'
        . ' LEFT JOIN cards c ON c.binder_id = b.id';

    private const string GROUP_BY = ' GROUP BY b.id, b.user_id, b.title, b.description, b.created_at, b.updated_at, u.username';

    public function __construct(private readonly PDO $connection)
    {
    }

    public function find(int $id): ?Binder
    {
        $statement = $this->connection->prepare(self::SELECT . ' WHERE b.id = :id' . self::GROUP_BY);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();
        return $row === false ? null : $this->createBinder($row);
    }

    /**
     * Search by keyword (binder title or description, or a card name, set code
     * or set name inside the binder) and/or by set, in the given order.
     *
     * @return list<Binder>
     */
    public function search(
        string $keyword,
        string $set,
        BinderOrdering $ordering,
        ?int $ownerId,
        int $limit,
        int $offset,
    ): array {
        [$where, $bindings] = $this->filters($keyword, $set, $ownerId);
        $statement = $this->connection->prepare(
            self::SELECT . $where . self::GROUP_BY
            . ' ORDER BY ' . $ordering->orderBy()
            . ' LIMIT :limit OFFSET :offset',
        );
        foreach ($bindings as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $binders = [];
        foreach ($statement->fetchAll() as $row) {
            $binders[] = $this->createBinder($row);
        }
        return $binders;
    }

    public function count(string $keyword, string $set, ?int $ownerId): int
    {
        [$where, $bindings] = $this->filters($keyword, $set, $ownerId);
        $statement = $this->connection->prepare('SELECT COUNT(*) FROM binders b' . $where);
        foreach ($bindings as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    /** @return list<Binder> */
    public function findByOwner(int $ownerId): array
    {
        return $this->search('', '', new NewestFirstOrdering(), $ownerId, 500, 0);
    }

    /** Vault-wide totals for the home page. */
    public function stats(): array
    {
        $statement = $this->connection->prepare(
            'SELECT (SELECT COUNT(*) FROM binders) AS binders,'
            . ' (SELECT COUNT(*) FROM cards) AS cards,'
            . ' (SELECT COALESCE(SUM(quantity), 0) FROM cards) AS copies,'
            . ' (SELECT COALESCE(SUM(quantity * price), 0) FROM cards) AS value,'
            . ' (SELECT COUNT(*) FROM users) AS collectors',
        );
        $statement->execute();
        $row = $statement->fetch() ?: [];
        return [
            'binders' => (int) ($row['binders'] ?? 0),
            'cards' => (int) ($row['cards'] ?? 0),
            'copies' => (int) ($row['copies'] ?? 0),
            'value' => (float) ($row['value'] ?? 0),
            'collectors' => (int) ($row['collectors'] ?? 0),
        ];
    }

    public function insert(Binder $binder): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO binders (user_id, title, description) VALUES (:user_id, :title, :description)',
        );
        $statement->bindValue(':user_id', $binder->userId, PDO::PARAM_INT);
        $statement->bindValue(':title', $binder->title, PDO::PARAM_STR);
        $statement->bindValue(':description', $binder->description, $binder->description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();
        return (int) $this->connection->lastInsertId();
    }

    public function update(Binder $binder): void
    {
        $statement = $this->connection->prepare(
            'UPDATE binders SET title = :title, description = :description WHERE id = :id',
        );
        $statement->bindValue(':id', $binder->id, PDO::PARAM_INT);
        $statement->bindValue(':title', $binder->title, PDO::PARAM_STR);
        $statement->bindValue(':description', $binder->description, $binder->description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();
    }

    /** The cards inside are removed by the ON DELETE CASCADE foreign key. */
    public function delete(int $id): void
    {
        $statement = $this->connection->prepare('DELETE FROM binders WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    /**
     * The WHERE clause shared by search() and count().
     *
     * @return array{0: string, 1: array<string, int|string>}
     */
    private function filters(string $keyword, string $set, ?int $ownerId): array
    {
        $conditions = [];
        $bindings = [];

        if ($keyword !== '') {
            $conditions[] = '(b.title LIKE :kw1 OR b.description LIKE :kw2 OR EXISTS ('
                . 'SELECT 1 FROM cards ck WHERE ck.binder_id = b.id'
                . ' AND (ck.name LIKE :kw3 OR ck.set_code LIKE :kw4 OR ck.set_name LIKE :kw5)))';
            foreach ([':kw1', ':kw2', ':kw3', ':kw4', ':kw5'] as $name) {
                $bindings[$name] = $this->containsPattern($keyword);
            }
        }

        if ($set !== '') {
            $conditions[] = 'EXISTS (SELECT 1 FROM cards cs WHERE cs.binder_id = b.id'
                . ' AND (cs.set_code = :set_code OR cs.set_name LIKE :set_name))';
            $bindings[':set_code'] = strtoupper($set);
            $bindings[':set_name'] = $this->containsPattern($set);
        }

        if ($ownerId !== null) {
            $conditions[] = 'b.user_id = :owner_id';
            $bindings[':owner_id'] = $ownerId;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        return [$where, $bindings];
    }

    private function createBinder(array $row): Binder
    {
        return new Binder(
            (int) $row['user_id'],
            $row['title'],
            $row['description'],
            (int) $row['id'],
            (string) $row['owner_name'],
            (string) $row['created_at'],
            (string) $row['updated_at'],
            (int) $row['card_count'],
            (int) $row['total_quantity'],
            (float) $row['total_value'],
        );
    }
}
