<?php
declare(strict_types=1);

namespace App\CardVault;

class Card
{
    public const int NAME_MAX = 150;
    public const int SET_NAME_MAX = 100;
    public const int COLLECTOR_NUMBER_MAX = 20;
    public const int NOTES_MAX = 255;
    public const int QUANTITY_MAX = 9999;
    public const float PRICE_MAX = 99999999.99;

    public private(set) ?int $id;

    public private(set) int $binderId;

    public private(set) Rarity $rarity;

    public private(set) CardCondition $condition;

    public private(set) bool $isFoil;

    public private(set) string $createdAt;

    public private(set) string $updatedAt;

    public string $name {
        set {
            $value = trim($value);

            if ($value === '') {
                throw new EmptyValueException('Card name cannot be empty.');
            }

            if (mb_strlen($value) > self::NAME_MAX) {
                throw new ValueTooLongException('Card name exceeds the maximum length.');
            }

            $this->name = $value;
        }
    }

    public string $setCode {
        set {
            $value = strtoupper(trim($value));

            if ($value === '') {
                throw new EmptyValueException('Set code cannot be empty.');
            }

            if (preg_match('/^[A-Z0-9]{2,10}$/', $value) !== 1) {
                throw new CardVaultInvalidFormatException('Set code must be 2 to 10 letters or digits.');
            }

            $this->setCode = $value;
        }
    }

    public string $setName {
        set {
            $value = trim($value);

            if ($value === '') {
                throw new EmptyValueException('Set name cannot be empty.');
            }

            if (mb_strlen($value) > self::SET_NAME_MAX) {
                throw new ValueTooLongException('Set name exceeds the maximum length.');
            }

            $this->setName = $value;
        }
    }

    public ?string $collectorNumber {
        set {
            $value = $value === null ? '' : trim($value);

            if (mb_strlen($value) > self::COLLECTOR_NUMBER_MAX) {
                throw new ValueTooLongException('Collector number exceeds the maximum length.');
            }

            $this->collectorNumber = $value === '' ? null : $value;
        }
    }

    public int $quantity {
        set {
            if ($value < 1 || $value > self::QUANTITY_MAX) {
                throw new InvalidQuantityException('Quantity must be between 1 and ' . self::QUANTITY_MAX . '.');
            }

            $this->quantity = $value;
        }
    }

    public float $price {
        set {
            if (!is_finite($value) || $value < 0 || $value > self::PRICE_MAX) {
                throw new InvalidPriceException('Price must be an amount between 0 and ' . self::PRICE_MAX . '.');
            }

            $this->price = round($value, 2);
        }
    }

    public ?string $notes {
        set {
            $value = $value === null ? '' : trim($value);

            if (mb_strlen($value) > self::NOTES_MAX) {
                throw new ValueTooLongException('Notes exceed the maximum length.');
            }

            $this->notes = $value === '' ? null : $value;
        }
    }

    public float $totalValue {
        get => $this->quantity * $this->price;
    }

    public function __construct(
        int $binderId,
        string $name,
        string $setCode,
        string $setName,
        ?string $collectorNumber,
        Rarity $rarity,
        CardCondition $condition,
        bool $isFoil,
        int $quantity,
        float $price,
        ?string $notes = null,
        ?int $id = null,
        string $createdAt = '',
        string $updatedAt = '',
    ) {
        $this->id = $id;
        $this->binderId = $binderId;
        $this->name = $name;
        $this->setCode = $setCode;
        $this->setName = $setName;
        $this->collectorNumber = $collectorNumber;
        $this->rarity = $rarity;
        $this->condition = $condition;
        $this->isFoil = $isFoil;
        $this->quantity = $quantity;
        $this->price = $price;
        $this->notes = $notes;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'binder_id' => $this->binderId,
            'name' => $this->name,
            'set_code' => $this->setCode,
            'set_name' => $this->setName,
            'collector_number' => $this->collectorNumber,
            'rarity' => $this->rarity->value,
            'condition' => $this->condition->value,
            'is_foil' => $this->isFoil,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'total_value' => round($this->totalValue, 2),
            'notes' => $this->notes,
        ];
    }
}
