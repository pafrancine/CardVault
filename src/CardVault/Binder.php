<?php
declare(strict_types=1);

namespace App\CardVault;

class Binder
{
    public const int TITLE_MIN = 3;
    public const int TITLE_MAX = 100;
    public const int DESCRIPTION_MAX = 1000;

    public private(set) ?int $id;

    public private(set) int $userId;

    public private(set) string $ownerName;

    public private(set) string $createdAt;

    public private(set) string $updatedAt;

    /** Aggregates computed by the repository's query, never stored columns. */
    public private(set) int $cardCount;

    public private(set) int $totalQuantity;

    public private(set) float $totalValue;

    public string $title {
        set {
            $value = trim($value);

            if ($value === '') {
                throw new EmptyValueException('Binder title cannot be empty.');
            }

            if (mb_strlen($value) > self::TITLE_MAX) {
                throw new ValueTooLongException('Binder title exceeds the maximum length.');
            }

            if (mb_strlen($value) < self::TITLE_MIN) {
                throw new CardVaultInvalidFormatException('Binder title is too short.');
            }

            $this->title = $value;
        }
    }

    public ?string $description {
        set {
            $value = $value === null ? '' : trim($value);

            if (mb_strlen($value) > self::DESCRIPTION_MAX) {
                throw new ValueTooLongException('Binder description exceeds the maximum length.');
            }

            $this->description = $value === '' ? null : $value;
        }
    }

    public function __construct(
        int $userId,
        string $title,
        ?string $description = null,
        ?int $id = null,
        string $ownerName = '',
        string $createdAt = '',
        string $updatedAt = '',
        int $cardCount = 0,
        int $totalQuantity = 0,
        float $totalValue = 0.0,
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->title = $title;
        $this->description = $description;
        $this->ownerName = $ownerName;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->cardCount = $cardCount;
        $this->totalQuantity = $totalQuantity;
        $this->totalValue = $totalValue;
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->userId;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'owner' => $this->ownerName,
            'card_count' => $this->cardCount,
            'total_quantity' => $this->totalQuantity,
            'total_value' => round($this->totalValue, 2),
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
