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

namespace AdminZone\ui;

use AdminZone\CsrfToken;
use AdminZone\ProductAccessories;

/**
 * Relations of a pricelist item to other items: what it requires and what extends it.
 *
 * @author Vítězslav Dvořák <info@vitexsoftware.cz>
 */
class AccessoriesEditor extends \Ease\Html\DivTag
{
    /**
     * @var array<string, string> code => name
     */
    private array $products;

    /**
     * @param int                                                                                       $itemId    edited item
     * @param string                                                                                    $code      its code
     * @param array<int, array{id: int, main: string, accessory: string, required: bool, note: string}> $relations its relations
     * @param array<string, string>                                                                     $products  pricelist to choose from: code => name
     */
    public function __construct(int $itemId, string $code, array $relations, array $products)
    {
        parent::__construct();
        $this->products = $products;
        $options = '';

        foreach ($products as $product => $name) {
            if (mb_strtoupper((string) $product) !== mb_strtoupper($code)) {
                $options .= '<option value="'.self::e((string) $product).'">'.self::e($name).'</option>';
            }
        }

        $mains = [];
        $accessories = [];

        foreach ($relations as $relation) {
            if (mb_strtoupper($relation['accessory']) === mb_strtoupper($code)) {
                $mains[] = $this->row($itemId, $relation, $relation['main']);
            } else {
                $accessories[] = $this->row($itemId, $relation, $relation['accessory']);
            }
        }

        $this->addItem(self::listing(_('Belongs to'), $mains));
        $this->addItem(self::listing(_('Accessories of this item'), $accessories));
        $this->addItem(
            '<form method="post" action="accessory.php">'.self::hidden($itemId)
            .'<input type="hidden" name="action" value="add">'
            .'<select class="form-select form-select-sm mb-1" name="side">'
            .'<option value="main">'.self::e(_('belongs to')).'</option>'
            .'<option value="accessory">'.self::e(_('has the accessory')).'</option></select>'
            .'<input class="form-control form-control-sm mb-1" type="text" name="code" maxlength="64" required autocomplete="off" list="accessory_products" placeholder="'.self::e(_('Code')).'">'
            .'<datalist id="accessory_products">'.$options.'</datalist>'
            .'<div class="form-check mb-1"><input class="form-check-input" type="checkbox" id="accessory_required" name="required" value="1">'
            .'<label class="form-check-label" for="accessory_required">'.self::e(_('cannot be ordered without it')).'</label></div>'
            .'<button type="submit" class="btn btn-sm btn-success">'.self::e(_('Add')).'</button></form>'
            .'<div class="form-text">'.self::e(sprintf(
                _('ClientZone adds the required main product to the cart. In AbraFlexi it is an accessory with the note %s.'),
                ProductAccessories::REQUIRED_WORD,
            )).'</div>',
        );
    }

    /**
     * @param array{id: int, main: string, accessory: string, required: bool, note: string} $relation
     */
    private function row(int $itemId, array $relation, string $other): string
    {
        return '<li class="d-flex justify-content-between align-items-center mb-1"><span>'.$this->link($other)
            .($relation['required'] ? ' <span class="badge bg-warning text-dark">'.self::e(_('required')).'</span>' : '').'</span>'
            .'<form method="post" action="accessory.php">'.self::hidden($itemId)
            .'<input type="hidden" name="action" value="remove"><input type="hidden" name="relation" value="'.$relation['id'].'">'
            .'<button type="submit" class="btn btn-sm btn-outline-danger" title="'.self::e(_('Remove')).'"><i class="fa fa-trash"></i></button></form></li>';
    }

    private function link(string $code): string
    {
        return '<span title="'.self::e($this->products[$code] ?? '').'">'.self::e($code).'</span>';
    }

    /**
     * @param array<int, string> $rows
     */
    private static function listing(string $caption, array $rows): string
    {
        return '<div class="fw-semibold">'.self::e($caption).'</div>'
            .($rows === [] ? '<div class="text-muted mb-2">'.self::e(_('none')).'</div>' : '<ul class="list-unstyled mb-2">'.implode('', $rows).'</ul>');
    }

    private static function hidden(int $itemId): string
    {
        return '<input type="hidden" name="'.CsrfToken::FIELD.'" value="'.self::e(CsrfToken::get()).'"><input type="hidden" name="id" value="'.$itemId.'">';
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}
