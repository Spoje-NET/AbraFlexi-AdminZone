<?php

declare(strict_types=1);

/**
 * This file is part of the AdminZone package
 *
 * https://github.com/VitexSoftware/AbraFlexi-AdminZone
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace AdminZone;

/**
 * Relations of pricelist items: the AbraFlexi evidence "prislustenstvi" (accessories).
 *
 * cenikOtec is the main product, cenik its accessory. When the note (poznam) contains the word
 * VYZADUJE, ClientZone adds the main product to the cart of a customer who orders the accessory
 * and does not have the main product yet.
 *
 * parse(), problem() and check() need no connection.
 *
 * @author Vítězslav Dvořák <info@vitexsoftware.cz>
 */
final class ProductAccessories
{
    public const EVIDENCE = 'prislustenstvi';
    public const REQUIRED_WORD = 'VYZADUJE';

    private function __construct()
    {
    }

    /**
     * Does the note say that the main product is required?
     */
    public static function isRequired(string $note): bool
    {
        return preg_match('/(?<![\p{L}\p{N}_])'.self::REQUIRED_WORD.'(?![\p{L}\p{N}_])/iu', $note) === 1;
    }

    /**
     * @param array<int|string, mixed> $rows rows of the evidence
     *
     * @return array<int, array{id: int, main: string, accessory: string, required: bool, note: string}>
     */
    public static function parse(array $rows): array
    {
        $relations = [];

        foreach ($rows as $row) {
            if (!\is_array($row) || (int) ($row['id'] ?? 0) <= 0) {
                continue;
            }

            $note = self::text($row['poznam'] ?? '');
            $relations[] = [
                'id' => (int) $row['id'],
                'main' => self::code($row['cenikOtec'] ?? ''),
                'accessory' => self::code($row['cenik'] ?? ''),
                'required' => self::isRequired($note),
                'note' => $note,
            ];
        }

        return $relations;
    }

    /**
     * Read the relations, of one item (on either side) or all of them.
     *
     * @return array<int, array{id: int, main: string, accessory: string, required: bool, note: string}>
     */
    public static function fetch(?string $code = null): array
    {
        $reader = new \AbraFlexi\RO(null, ['evidence' => self::EVIDENCE, 'nativeTypes' => false]);
        $columns = ['id', 'cenik', 'cenikOtec', 'poznam'];

        if ($code === null) {
            $rows = $reader->getColumnsFromAbraFlexi($columns, ['limit' => 0]);

            return self::parse(\is_array($rows) ? $rows : []);
        }

        $relations = [];

        foreach (['cenikOtec', 'cenik'] as $side) {
            $rows = $reader->getColumnsFromAbraFlexi($columns, [$side => \AbraFlexi\Functions::code($code), 'limit' => 0]);

            foreach (self::parse(\is_array($rows) ? $rows : []) as $relation) {
                $relations[$relation['id']] = $relation;
            }
        }

        return array_values($relations);
    }

    /**
     * Why the relation must not be added.
     *
     * @param array<int, array{id: int, main: string, accessory: string, required: bool, note: string}> $existing all relations
     *
     * @return null|string explanation for the operator, null when it may be added
     */
    public static function problem(string $main, string $accessory, bool $required, array $existing): ?string
    {
        if ($main === '' || $accessory === '') {
            return _('Choose the product');
        }

        if (self::same($main, $accessory)) {
            return _('A product cannot be an accessory of itself');
        }

        foreach ($existing as $relation) {
            if (self::same($relation['main'], $main) && self::same($relation['accessory'], $accessory)) {
                return _('The products are already related this way');
            }
        }

        // "accessory needs main": refuse when main already needs accessory, directly or through others
        if ($required && \in_array(mb_strtoupper($accessory), self::allRequiredBy($main, $existing), true)) {
            return _('The products would require each other');
        }

        return null;
    }

    /**
     * Problems of the relations in the pricelist.
     *
     * @param array<int, array<string, mixed>>                                                           $items     rows of "cenik"
     * @param array<int, array{id: int, main: string, accessory: string, required: bool, note: string}> $relations all relations
     *
     * @return array<int, PricelistFinding>
     */
    public static function check(array $items, array $relations): array
    {
        $checker = new PricelistChecker();
        $byCode = [];

        foreach ($items as $item) {
            $byCode[mb_strtoupper(self::text($item['kod'] ?? ''))] = $item;
        }

        $findings = [];

        foreach ($relations as $relation) {
            $accessory = $byCode[mb_strtoupper($relation['accessory'])] ?? null;
            $main = $byCode[mb_strtoupper($relation['main'])] ?? null;

            if ($accessory === null || !$relation['required'] || !$checker->isOffered($accessory)) {
                continue;
            }

            if ($main === null || !$checker->isOffered($main)) {
                $findings[] = new PricelistFinding(
                    PricelistFinding::ERROR,
                    'required-not-offered',
                    $relation['accessory'],
                    (int) ($accessory['id'] ?? 0),
                    sprintf(_('Requires %s, which is not offered: customers who do not have it cannot order this item'), $relation['main']),
                );
            }

            if (\in_array(mb_strtoupper($relation['accessory']), self::allRequiredBy($relation['accessory'], $relations), true)) {
                $findings[] = new PricelistFinding(
                    PricelistFinding::ERROR,
                    'required-cycle',
                    $relation['accessory'],
                    (int) ($accessory['id'] ?? 0),
                    _('The required products require each other in a circle'),
                );
            }
        }

        return $findings;
    }

    /**
     * Store a new relation.
     */
    public static function add(string $main, string $accessory, bool $required): bool
    {
        $writer = new \AbraFlexi\RW(null, ['evidence' => self::EVIDENCE]);
        $writer->insertToAbraFlexi([
            'cenikOtec' => \AbraFlexi\Functions::code($main),
            'cenik' => \AbraFlexi\Functions::code($accessory),
            'poznam' => $required ? self::REQUIRED_WORD : '',
        ]);

        return $writer->lastResponseCode === 201;
    }

    /**
     * Remove a relation.
     */
    public static function remove(int $id): bool
    {
        $writer = new \AbraFlexi\RW(null, ['evidence' => self::EVIDENCE]);

        return (bool) $writer->deleteFromAbraFlexi($id);
    }

    /**
     * Codes (upper case) the product requires, directly or through others.
     *
     * @param array<int, array{id: int, main: string, accessory: string, required: bool, note: string}> $relations
     *
     * @return array<int, string>
     */
    private static function allRequiredBy(string $code, array $relations): array
    {
        $found = [];
        $queue = [mb_strtoupper($code)];

        while ($queue !== []) {
            $current = array_shift($queue);

            foreach ($relations as $relation) {
                $main = mb_strtoupper($relation['main']);

                if ($relation['required'] && mb_strtoupper($relation['accessory']) === $current && !isset($found[$main])) {
                    $found[$main] = $main;
                    $queue[] = $main;
                }
            }
        }

        return array_values($found);
    }

    private static function same(string $a, string $b): bool
    {
        return mb_strtoupper($a) === mb_strtoupper($b);
    }

    private static function code(mixed $reference): string
    {
        return trim((string) preg_replace('/^code:/i', '', self::text($reference)));
    }

    private static function text(mixed $value): string
    {
        if (\is_array($value)) {
            $value = $value['value'] ?? '';
        }

        return \is_scalar($value) || $value instanceof \Stringable ? trim((string) $value) : '';
    }
}
