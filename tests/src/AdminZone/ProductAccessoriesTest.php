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

namespace Test\AdminZone;

use AdminZone\ProductAccessories;
use PHPUnit\Framework\TestCase;

class ProductAccessoriesTest extends TestCase
{
    public function testRowsAreRead(): void
    {
        $this->assertSame(
            [['id' => 1, 'main' => 'MCPRACK', 'accessory' => 'MCP-ZABBIX', 'required' => true, 'note' => 'VYZADUJE']],
            ProductAccessories::parse([
                ['id' => '1', 'cenikOtec' => 'code:MCPRACK', 'cenik' => 'code:MCP-ZABBIX', 'poznam' => 'VYZADUJE'],
                ['cenik' => 'code:X'],
                'message',
            ]),
        );
        $this->assertFalse(ProductAccessories::isRequired('NEVYZADUJE'));
    }

    public function testWhatMayBeAdded(): void
    {
        $existing = [self::relation(1, 'A', 'B', true), self::relation(2, 'B', 'C', true)];
        $this->assertNull(ProductAccessories::problem('X', 'Y', true, $existing));
        $this->assertNotNull(ProductAccessories::problem('', 'Y', true, $existing));
        $this->assertNotNull(ProductAccessories::problem('x', 'X', false, $existing));
        $this->assertNotNull(ProductAccessories::problem('a', 'b', false, $existing));
        // C needs B needs A: A must not need C
        $this->assertNotNull(ProductAccessories::problem('C', 'A', true, $existing));
        $this->assertNull(ProductAccessories::problem('C', 'A', false, $existing));
    }

    public function testRequiredProductMustBeOffered(): void
    {
        $offered = static fn (int $id, string $code): array => ['id' => $id, 'kod' => $code, 'stitky' => 'ESHOP, AKTIVNI'];
        $hidden = ['id' => 9, 'kod' => 'HIDDEN', 'stitky' => ''];
        $rules = static fn (array $items, array $relations): array => array_column(array_map(get_object_vars(...), ProductAccessories::check($items, $relations)), 'rule');

        $this->assertSame([], $rules([$offered(1, 'A'), $offered(2, 'B')], [self::relation(1, 'A', 'B', true)]));
        $this->assertSame(['required-not-offered'], $rules([$offered(2, 'B'), $hidden], [self::relation(1, 'HIDDEN', 'B', true)]));
        $this->assertSame(['required-not-offered'], $rules([$offered(2, 'B')], [self::relation(1, 'GONE', 'B', true)]));
        $this->assertSame([], $rules([$offered(2, 'B'), $hidden], [self::relation(1, 'HIDDEN', 'B', false)]));
        $this->assertSame([], $rules([$offered(1, 'A'), $hidden], [self::relation(1, 'A', 'HIDDEN', true)]));
        $this->assertContains('required-cycle', $rules([$offered(1, 'A'), $offered(2, 'B')], [self::relation(1, 'A', 'B', true), self::relation(2, 'B', 'A', true)]));
    }

    public function testEditorShowsBothSides(): void
    {
        $html = (string) new \AdminZone\ui\AccessoriesEditor(7, 'B', [self::relation(1, 'A', 'B', true), self::relation(2, 'B', 'C', false)], ['A' => 'Product <A>', 'B' => 'Self', 'C' => 'Product C']);
        $this->assertSame(2, substr_count($html, 'value="remove"'));
        $this->assertStringContainsString('Product &lt;A&gt;', $html);
        $this->assertStringContainsString('<option value="C">', $html);
        $this->assertStringNotContainsString('<option value="B">', $html);
        $this->assertStringContainsString('name="required"', $html);
    }

    /**
     * @return array{id: int, main: string, accessory: string, required: bool, note: string}
     */
    private static function relation(int $id, string $main, string $accessory, bool $required): array
    {
        return ['id' => $id, 'main' => $main, 'accessory' => $accessory, 'required' => $required, 'note' => $required ? 'VYZADUJE' : ''];
    }
}
